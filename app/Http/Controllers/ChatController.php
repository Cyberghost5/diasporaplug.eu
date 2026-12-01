<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    /**
     * List user conversations and optionally show the selected conversation.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $artisanProfile = $user->artisanProfile;

        // Fetch all conversations where user is client or artisan
        $conversations = Conversation::with([
            'client',
            'artisanProfile.user',
            'booking.service',
            'messages' => fn($q) => $q->latest()->limit(1),
        ])
        ->where(function ($query) use ($user, $artisanProfile) {
            $query->where('client_id', $user->id);
            if ($artisanProfile) {
                $query->orWhere('artisan_profile_id', $artisanProfile->id);
            }
        })
        ->orderByDesc('last_message_at')
        ->orderByDesc('updated_at')
        ->get();

        $selectedConversationId = $request->query('conversation_id');
        $activeConversation = null;

        if ($selectedConversationId) {
            $activeConversation = $conversations->firstWhere('id', (int) $selectedConversationId);
        }

        // If none selected but conversations exist, pick the first
        if (! $activeConversation && $conversations->isNotEmpty()) {
            $activeConversation = $conversations->first();
        }

        $activeMessages = [];
        if ($activeConversation) {
            // Mark unread messages as read
            Message::where('conversation_id', $activeConversation->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $activeMessages = Message::with('sender')
                ->where('conversation_id', $activeConversation->id)
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(fn($m) => [
                    'id' => $m->id,
                    'sender_id' => $m->sender_id,
                    'sender_name' => $m->sender?->name ?? 'User',
                    'sender_avatar' => $m->sender?->avatar_url,
                    'is_me' => $m->sender_id === $user->id,
                    'body' => $m->body,
                    'attachment_url' => $m->attachment_url,
                    'created_at' => $m->created_at->format('H:i, M j'),
                    'is_read' => $m->read_at !== null,
                ]);
        }

        $formattedConversations = $conversations->map(function ($c) use ($user) {
            $isClient = $c->client_id === $user->id;
            $partnerName = $isClient 
                ? ($c->artisanProfile?->business_name ?? $c->artisanProfile?->user?->name ?? 'Artisan')
                : ($c->client?->name ?? 'Client');

            $partnerAvatar = $isClient
                ? ($c->artisanProfile?->avatar_url ?? $c->artisanProfile?->user?->avatar_url)
                : $c->client?->avatar_url;

            $lastMsg = $c->messages->first();

            $unreadCount = Message::where('conversation_id', $c->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->count();

            return [
                'id' => $c->id,
                'partner_name' => $partnerName,
                'partner_avatar' => $partnerAvatar,
                'partner_role' => $isClient ? 'Artisan Provider' : 'Client',
                'artisan_slug' => $c->artisanProfile?->slug,
                'last_message' => $lastMsg ? $lastMsg->body : 'Conversation started',
                'last_message_time' => $c->last_message_at ? $c->last_message_at->diffForHumans() : $c->created_at->diffForHumans(),
                'unread_count' => $unreadCount,
                'booking' => $c->booking ? [
                    'id' => $c->booking->id,
                    'reference' => $c->booking->booking_reference,
                    'service_title' => $c->booking->service?->title ?? 'Custom Booking',
                    'status' => $c->booking->status,
                    'total_amount' => $c->booking->total_amount,
                ] : null,
            ];
        });

        return Inertia::render('Messages/Index', [
            'conversations' => $formattedConversations,
            'activeConversationId' => $activeConversation?->id,
            'activeConversation' => $activeConversation ? [
                'id' => $activeConversation->id,
                'partner_name' => $activeConversation->client_id === $user->id
                    ? ($activeConversation->artisanProfile?->business_name ?? 'Artisan')
                    : ($activeConversation->client?->name ?? 'Client'),
                'partner_role' => $activeConversation->client_id === $user->id ? 'Artisan Provider' : 'Client',
                'partner_city' => $activeConversation->artisanProfile?->city,
                'artisan_slug' => $activeConversation->artisanProfile?->slug,
                'booking' => $activeConversation->booking ? [
                    'id' => $activeConversation->booking->id,
                    'reference' => $activeConversation->booking->booking_reference,
                    'service_title' => $activeConversation->booking->service?->title ?? 'Custom Booking',
                    'status' => $activeConversation->booking->status,
                    'total_amount' => $activeConversation->booking->total_amount,
                ] : null,
            ] : null,
            'messages' => $activeMessages,
        ]);
    }

    /**
     * Start a conversation with an artisan or from a booking.
     */
    public function start(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'artisan_profile_id' => 'nullable|exists:artisan_profiles,id',
            'booking_reference' => 'nullable|string|exists:bookings,booking_reference',
            'initial_message' => 'nullable|string|max:2000',
        ]);

        $artisanProfileId = $validated['artisan_profile_id'] ?? null;
        $booking = null;

        if (! empty($validated['booking_reference'])) {
            $booking = Booking::with('artisanProfile')->where('booking_reference', $validated['booking_reference'])->first();
            if ($booking) {
                $artisanProfileId = $booking->artisan_profile_id;
            }
        }

        if (! $artisanProfileId) {
            return redirect()->back()->withErrors(['error' => 'Valid artisan or booking reference required.']);
        }

        $artisanProfile = ArtisanProfile::findOrFail($artisanProfileId);

        // Don't allow artisan to start chat with themselves
        if ($artisanProfile->user_id === $user->id) {
            return redirect()->back()->withErrors(['error' => 'You cannot start a conversation with your own artisan profile.']);
        }

        // Find or create conversation (Free Access allows clients to connect directly)
        $conversation = Conversation::firstOrCreate(
            [
                'client_id' => $user->id,
                'artisan_profile_id' => $artisanProfile->id,
            ],
            [
                'booking_id' => $booking?->id,
                'last_message_at' => now(),
            ]
        );

        // If booking was passed and existing conversation had no booking, associate it
        if ($booking && ! $conversation->booking_id) {
            $conversation->update(['booking_id' => $booking->id]);
        }

        // If initial message provided, create it
        if (! empty($validated['initial_message'])) {
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'body' => $validated['initial_message'],
            ]);
            $conversation->update(['last_message_at' => now()]);
        }

        return redirect()->route('messages.index', ['conversation_id' => $conversation->id]);
    }

    /**
     * Send a message inside a conversation.
     */
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = Auth::user();

        // Check authorization: user must be client or artisan owner
        $isClient = $conversation->client_id === $user->id;
        $isArtisan = $conversation->artisanProfile?->user_id === $user->id;

        if (! $isClient && ! $isArtisan) {
            abort(403, 'Unauthorized conversation access.');
        }

        $validated = $request->validate([
            'body' => 'nullable|string|max:3000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        if (empty($validated['body']) && ! $request->hasFile('attachment')) {
            return redirect()->back()->withErrors(['body' => 'Message body or attachment required.']);
        }

        $attachmentUrl = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('attachments', 'public');
            $attachmentUrl = '/storage/' . $path;
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $validated['body'] ?? null,
            'attachment_url' => $attachmentUrl,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()->route('messages.index', ['conversation_id' => $conversation->id])
            ->with('status', 'Message sent.');
    }
}
