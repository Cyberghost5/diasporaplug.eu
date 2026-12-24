<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $conversations = $this->fetchUserConversations($user);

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
            $this->markIncomingAsRead($activeConversation->id, $user->id);

            $activeMessages = Message::with('sender:id,name,avatar_url')
                ->where('conversation_id', $activeConversation->id)
                ->orderBy('id', 'asc')
                ->get()
                ->map(fn($m) => $this->formatMessage($m, $user));
        }

        return Inertia::render('Messages/Index', [
            'conversations' => $this->formatConversationsList($conversations, $user),
            'activeConversationId' => $activeConversation?->id,
            'activeConversation' => $activeConversation ? [
                'id' => $activeConversation->id,
                'partner_name' => $activeConversation->client_id === $user->id
                    ? ($activeConversation->artisanProfile?->business_name ?? 'Artisan')
                    : ($activeConversation->client?->name ?? 'Client'),
                'partner_avatar' => $activeConversation->client_id === $user->id
                    ? $activeConversation->artisanProfile?->displayAvatarUrl()
                    : $activeConversation->client?->avatar_url,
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
     * Lightweight JSON polling endpoint invoked every second while on the chat screen.
     */
    public function poll(Request $request): JsonResponse
    {
        $user = Auth::user();
        $conversationId = (int) $request->query('conversation_id', 0);
        $afterId = max(0, (int) $request->query('after_id', 0));

        $newMessages = [];
        $readMessageIds = [];

        if ($conversationId > 0) {
            $conversation = Conversation::with('artisanProfile:id,user_id')->find($conversationId);

            if (! $conversation || ! $this->userCanAccessConversation($user, $conversation)) {
                abort(403, 'Unauthorized conversation access.');
            }

            $this->markIncomingAsRead($conversation->id, $user->id);

            $newMessages = Message::with('sender:id,name,avatar_url')
                ->where('conversation_id', $conversation->id)
                ->where('id', '>', $afterId)
                ->orderBy('id', 'asc')
                ->get()
                ->map(fn($m) => $this->formatMessage($m, $user))
                ->values();

            $readMessageIds = Message::where('conversation_id', $conversation->id)
                ->where('sender_id', $user->id)
                ->whereNotNull('read_at')
                ->orderByDesc('id')
                ->limit(100)
                ->pluck('id')
                ->values();
        }

        $conversations = $this->fetchUserConversations($user);

        return response()->json([
            'new_messages' => $newMessages,
            'read_message_ids' => $readMessageIds,
            'conversations' => $this->formatConversationsList($conversations, $user),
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
        $clientId = $user->id;

        if (! empty($validated['booking_reference'])) {
            $booking = Booking::with('artisanProfile')->where('booking_reference', $validated['booking_reference'])->firstOrFail();

            $isBookingClient = (int) $booking->client_id === (int) $user->id;
            $isBookingArtisan = $booking->artisanProfile && (int) $booking->artisanProfile->user_id === (int) $user->id;
            if (! $isBookingClient && ! $isBookingArtisan) {
                abort(403, 'Unauthorized conversation access.');
            }

            $artisanProfile = $booking->artisanProfile;
            $clientId = (int) $booking->client_id;
        } else {
            if (! $artisanProfileId) {
                return redirect()->back()->withErrors(['error' => 'Valid artisan or booking reference required.']);
            }

            $artisanProfile = ArtisanProfile::findOrFail($artisanProfileId);

            if ((int) $artisanProfile->user_id === (int) $user->id) {
                return redirect()->back()->withErrors(['error' => 'You cannot start a conversation with your own artisan profile.']);
            }
        }

        if ((int) $clientId === (int) $artisanProfile->user_id) {
            return redirect()->back()->withErrors(['error' => 'You cannot start a conversation with your own artisan profile.']);
        }

        // Find or create conversation between booking client and artisan profile
        $conversation = Conversation::firstOrCreate(
            [
                'client_id' => $clientId,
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
    public function store(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        if (! $this->userCanAccessConversation($user, $conversation)) {
            abort(403, 'Unauthorized conversation access.');
        }

        $validated = $request->validate([
            'body' => 'nullable|string|max:3000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        if (empty($validated['body']) && ! $request->hasFile('attachment')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Message body or attachment required.',
                    'errors' => ['body' => ['Message body or attachment required.']],
                ], 422);
            }

            return redirect()->back()->withErrors(['body' => 'Message body or attachment required.']);
        }

        $attachmentUrl = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('attachments', 'public');
            $attachmentUrl = '/storage/' . $path;
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $validated['body'] ?? null,
            'attachment_url' => $attachmentUrl,
        ]);

        $conversation->update(['last_message_at' => now()]);

        if ($request->expectsJson()) {
            $message->load('sender:id,name,avatar_url');

            return response()->json([
                'message' => $this->formatMessage($message, $user),
            ], 201);
        }

        return redirect()->route('messages.index', ['conversation_id' => $conversation->id])
            ->with('status', 'Message sent.');
    }

    protected function userCanAccessConversation($user, Conversation $conversation): bool
    {
        return $conversation->client_id === $user->id
            || $conversation->artisanProfile?->user_id === $user->id;
    }

    protected function markIncomingAsRead(int $conversationId, int $userId): void
    {
        Message::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    protected function fetchUserConversations($user): Collection
    {
        $profileIds = $user->artisanProfiles()->pluck('id');

        return Conversation::with([
            'client:id,name,avatar_url',
            'artisanProfile:id,user_id,business_name,slug,city,avatar_url',
            'artisanProfile.user:id,name,avatar_url',
            'booking.service:id,title',
            'messages' => fn($q) => $q->latest()->limit(1),
        ])
            ->where(function ($query) use ($user, $profileIds) {
                $query->where('client_id', $user->id);
                if ($profileIds->isNotEmpty()) {
                    $query->orWhereIn('artisan_profile_id', $profileIds);
                }
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->get();
    }

    protected function formatConversationsList(Collection $conversations, $user): Collection
    {
        $convoIds = $conversations->pluck('id');
        $unreadCounts = $convoIds->isEmpty()
            ? collect()
            : Message::selectRaw('conversation_id, COUNT(*) as unread_count')
                ->whereIn('conversation_id', $convoIds)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->groupBy('conversation_id')
                ->pluck('unread_count', 'conversation_id');

        return $conversations->map(function ($c) use ($user, $unreadCounts) {
            $isClient = $c->client_id === $user->id;
            $partnerName = $isClient
                ? ($c->artisanProfile?->business_name ?? $c->artisanProfile?->user?->name ?? 'Artisan')
                : ($c->client?->name ?? 'Client');

            $partnerAvatar = $isClient
                ? $c->artisanProfile?->displayAvatarUrl()
                : $c->client?->avatar_url;

            $lastMsg = $c->messages->first();

            return [
                'id' => $c->id,
                'partner_name' => $partnerName,
                'partner_avatar' => $partnerAvatar,
                'partner_role' => $isClient ? 'Artisan Provider' : 'Client',
                'artisan_slug' => $c->artisanProfile?->slug,
                'last_message' => $lastMsg ? ($lastMsg->body ?: 'Sent an attachment') : 'Conversation started',
                'last_message_time' => $c->last_message_at ? $c->last_message_at->diffForHumans() : $c->created_at->diffForHumans(),
                'unread_count' => (int) ($unreadCounts[$c->id] ?? 0),
                'booking' => $c->booking ? [
                    'id' => $c->booking->id,
                    'reference' => $c->booking->booking_reference,
                    'service_title' => $c->booking->service?->title ?? 'Custom Booking',
                    'status' => $c->booking->status,
                    'total_amount' => $c->booking->total_amount,
                ] : null,
            ];
        })->values();
    }

    protected function formatMessage(Message $message, $user): array
    {
        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? 'User',
            'sender_avatar' => $message->sender?->avatar_url,
            'is_me' => $message->sender_id === $user->id,
            'body' => $message->body,
            'attachment_url' => $message->attachment_url,
            'created_at' => $message->created_at->format('H:i, M j'),
            'is_read' => $message->read_at !== null,
        ];
    }
}
