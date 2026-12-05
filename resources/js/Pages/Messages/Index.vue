<script setup>
import { ref, nextTick, watch, onMounted, onBeforeUnmount } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    MessageSquare, 
    Send, 
    Paperclip, 
    Search, 
    Check, 
    CheckCheck, 
    ShieldCheck, 
    ArrowLeft, 
    ExternalLink,
    AlertCircle,
    Calendar,
    Briefcase
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();

const props = defineProps({
    conversations: {
        type: Array,
        default: () => [],
    },
    activeConversationId: {
        type: [Number, String, null],
        default: null,
    },
    activeConversation: {
        type: Object,
        default: null,
    },
    messages: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref('');
const messagesContainer = ref(null);
const fileInput = ref(null);

const messageBody = ref('');
const attachmentFile = ref(null);
const isSending = ref(false);
const sendError = ref('');

const localConversations = ref([...props.conversations]);
const localMessages = ref([...props.messages]);
const filteredConversations = ref([...props.conversations]);
const isTabVisible = ref(typeof document === 'undefined' ? true : document.visibilityState === 'visible');

let pollTimer = null;
let pollAbortController = null;
let isPolling = false;
let isUnmounted = false;

watch(() => props.conversations, (next) => {
    localConversations.value = [...next];
}, { deep: true });

watch([() => props.activeConversationId, () => props.messages], ([, nextMessages]) => {
    localMessages.value = [...nextMessages];
    scrollToBottom();
}, { deep: true });

watch([localConversations, searchQuery], () => {
    if (!searchQuery.value.trim()) {
        filteredConversations.value = localConversations.value;
    } else {
        const q = searchQuery.value.toLowerCase();
        filteredConversations.value = localConversations.value.filter(c => 
            c.partner_name.toLowerCase().includes(q) ||
            (c.last_message && c.last_message.toLowerCase().includes(q))
        );
    }
}, { immediate: true, deep: true });

function scrollToBottom() {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
        }
    });
}

function getLastMessageId() {
    if (localMessages.value.length === 0) return 0;
    return localMessages.value[localMessages.value.length - 1].id || 0;
}

function appendUniqueMessage(incoming) {
    if (!incoming || !incoming.id) return false;
    const exists = localMessages.value.some(m => m.id === incoming.id);
    if (exists) return false;
    localMessages.value.push(incoming);
    return true;
}

function stopPolling() {
    if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
    }
    if (pollAbortController) {
        pollAbortController.abort();
        pollAbortController = null;
    }
}

function scheduleNextPoll() {
    if (isUnmounted || !isTabVisible.value) return;
    if (pollTimer) clearTimeout(pollTimer);
    pollTimer = setTimeout(() => {
        runPoll();
    }, 1000);
}

async function runPoll() {
    if (isUnmounted || !isTabVisible.value || isPolling) {
        return;
    }

    isPolling = true;
    const requestConvoId = props.activeConversationId;
    const afterId = requestConvoId ? getLastMessageId() : 0;

    pollAbortController = new AbortController();

    try {
        const { data } = await window.axios.get(route('messages.poll'), {
            params: {
                conversation_id: requestConvoId || undefined,
                after_id: afterId,
            },
            signal: pollAbortController.signal,
        });

        // Ignore response if user switched conversations while poll was in flight
        if (requestConvoId === props.activeConversationId) {
            let addedAny = false;
            if (Array.isArray(data.new_messages)) {
                for (const msg of data.new_messages) {
                    if (appendUniqueMessage(msg)) {
                        addedAny = true;
                    }
                }
            }

            if (Array.isArray(data.read_message_ids) && data.read_message_ids.length > 0) {
                const readSet = new Set(data.read_message_ids);
                for (const msg of localMessages.value) {
                    if (msg.is_me && !msg.is_read && readSet.has(msg.id)) {
                        msg.is_read = true;
                    }
                }
            }

            if (addedAny) {
                scrollToBottom();
            }
        }

        if (Array.isArray(data.conversations)) {
            localConversations.value = data.conversations;
        }
    } catch (error) {
        // Ignore deliberate aborts on navigation or visibility changes
    } finally {
        isPolling = false;
        pollAbortController = null;
        scheduleNextPoll();
    }
}

function handleVisibilityChange() {
    isTabVisible.value = document.visibilityState === 'visible';
    if (isTabVisible.value) {
        stopPolling();
        runPoll();
    } else {
        stopPolling();
    }
}

onMounted(() => {
    scrollToBottom();
    document.addEventListener('visibilitychange', handleVisibilityChange);
    if (isTabVisible.value) {
        scheduleNextPoll();
    }
});

onBeforeUnmount(() => {
    isUnmounted = true;
    stopPolling();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
});

function selectConversation(id) {
    stopPolling();
    router.get(route('messages.index'), { conversation_id: id }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            scheduleNextPoll();
        },
    });
}

function handleFileChange(event) {
    const file = event.target.files[0];
    if (file) {
        attachmentFile.value = file;
    }
}

async function sendMessage() {
    if (!props.activeConversationId || isSending.value) return;
    if (!messageBody.value.trim() && !attachmentFile.value) return;

    isSending.value = true;
    sendError.value = '';

    const formData = new FormData();
    if (messageBody.value.trim()) {
        formData.append('body', messageBody.value.trim());
    }
    if (attachmentFile.value) {
        formData.append('attachment', attachmentFile.value);
    }

    try {
        const { data } = await window.axios.post(
            route('messages.store', props.activeConversationId),
            formData,
            {
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'multipart/form-data',
                },
            }
        );

        if (data?.message) {
            appendUniqueMessage(data.message);
            const activeConvo = localConversations.value.find(c => c.id === props.activeConversationId);
            if (activeConvo) {
                activeConvo.last_message = data.message.body || t('msg_sent_attachment');
                activeConvo.last_message_time = t('msg_just_now');
            }
        }

        messageBody.value = '';
        attachmentFile.value = null;
        if (fileInput.value) fileInput.value.value = '';
        scrollToBottom();
    } catch (error) {
        sendError.value = error?.response?.data?.message || t('msg_send_error');
    } finally {
        isSending.value = false;
    }
}

function formatPartnerRole(role) {
    if (role === 'Artisan Provider') return t('msg_role_artisan');
    if (role === 'Client') return t('msg_role_client');
    return role;
}
</script>

<template>
    <Head :title="t('msg_page_title')" />

    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <!-- Header title -->
            <div class="mb-6 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-white flex items-center gap-2.5">
                        <MessageSquare class="w-6 h-6 text-brand-teal-400" />
                        <span>{{ t('msg_heading') }}</span>
                    </h1>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('msg_subheading') }}
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/[0.04] border border-white/10 text-[11px] font-semibold">
                    <span
                        :class="[
                            'w-2 h-2 rounded-full',
                            isTabVisible ? 'bg-emerald-400 animate-pulse' : 'bg-slate-500'
                        ]"
                    ></span>
                    <span :class="isTabVisible ? 'text-emerald-300' : 'text-slate-400'">
                        {{ isTabVisible ? t('msg_live_chat') : t('msg_paused') }}
                    </span>
                </div>
            </div>

            <!-- Chat Interface Split Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl min-h-[680px] h-[calc(100vh-220px)]">
                
                <!-- Left Sidebar: Conversations List (4 Cols) -->
                <div class="lg:col-span-4 border-r border-white/10 flex flex-col h-full bg-[#050A0E]">
                    <!-- Search Input -->
                    <div class="p-4 border-b border-white/10">
                        <div class="relative">
                            <Search class="w-4 h-4 text-slate-500 absolute left-3.5 top-3" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                :placeholder="t('msg_search_placeholder')"
                                class="w-full pl-10 pr-4 py-2 bg-white/[0.04] border border-white/10 rounded-2xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-teal-500 transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Conversations Scroll Area -->
                    <div class="flex-1 overflow-y-auto divide-y divide-white/[0.05]">
                        <div
                            v-if="filteredConversations.length === 0"
                            class="p-8 text-center text-slate-500 text-xs flex flex-col items-center justify-center h-48"
                        >
                            <MessageSquare class="w-8 h-8 text-slate-600 mb-2 opacity-50" />
                            <span>{{ t('msg_no_conversations') }}</span>
                            <Link :href="route('explore')" class="mt-3 text-brand-teal-400 font-bold hover:underline">
                                {{ t('msg_browse_artisans') }} &rarr;
                            </Link>
                        </div>

                        <div
                            v-for="convo in filteredConversations"
                            :key="convo.id"
                            @click="selectConversation(convo.id)"
                            :class="[
                                'p-4 cursor-pointer transition-colors flex items-start gap-3.5 relative hover:bg-white/[0.03]',
                                activeConversationId === convo.id ? 'bg-brand-teal-950/40 border-l-4 border-brand-teal-500' : ''
                            ]"
                        >
                            <!-- Avatar / Initials -->
                            <div class="relative flex-shrink-0">
                                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-brand-teal-500 to-brand-orange-500 p-0.5 shadow-md">
                                    <div class="w-full h-full bg-[#070D12] rounded-[14px] overflow-hidden">
                                        <UserAvatar
                                            :src="convo.partner_avatar"
                                            :name="convo.partner_name"
                                            text-class="text-sm"
                                        />
                                    </div>
                                </div>
                                <span v-if="convo.unread_count > 0" class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-brand-orange-500 text-white text-[10px] font-black flex items-center justify-center shadow-lg animate-pulse">
                                    {{ convo.unread_count }}
                                </span>
                            </div>

                            <!-- Details -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h4 class="text-xs font-bold text-white truncate flex items-center gap-1.5">
                                        <span>{{ convo.partner_name }}</span>
                                        <ShieldCheck v-if="convo.partner_role === 'Artisan Provider'" class="w-3.5 h-3.5 text-brand-teal-400 flex-shrink-0" />
                                    </h4>
                                    <span class="text-[10px] text-slate-500 flex-shrink-0">{{ convo.last_message_time }}</span>
                                </div>

                                <p class="text-xs text-slate-400 truncate mt-1">
                                    {{ convo.last_message }}
                                </p>

                                <!-- Booking chip if present -->
                                <div v-if="convo.booking" class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/[0.04] border border-white/5 text-[10px] text-brand-teal-300 font-semibold truncate">
                                    <Briefcase class="w-3 h-3 text-brand-orange-400" />
                                    <span>#{{ convo.booking.reference }} &bull; {{ convo.booking.service_title }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Main Panel: Active Conversation (8 Cols) -->
                <div class="lg:col-span-8 flex flex-col h-full bg-[#04080C]/60">
                    <template v-if="activeConversation">
                        <!-- Top Partner Header -->
                        <div class="p-4 border-b border-white/10 flex items-center justify-between bg-[#070D12]/90 backdrop-blur-md">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl overflow-hidden border border-brand-teal-500/30 shrink-0">
                                    <UserAvatar
                                        :src="activeConversation.partner_avatar"
                                        :name="activeConversation.partner_name"
                                        text-class="text-sm"
                                    />
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-black text-white">{{ activeConversation.partner_name }}</h3>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-teal-500/10 text-brand-teal-400 border border-brand-teal-500/20">
                                            {{ formatPartnerRole(activeConversation.partner_role) }}
                                        </span>
                                    </div>
                                    <p v-if="activeConversation.partner_city" class="text-[11px] text-slate-400">
                                        {{ t('msg_operating_in', { city: activeConversation.partner_city }) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Right actions (View Profile or View Booking) -->
                            <div class="flex items-center gap-2">
                                <Link
                                    v-if="activeConversation.artisan_slug"
                                    :href="route('artisan.show', activeConversation.artisan_slug)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] text-slate-300 transition-colors flex items-center gap-1.5"
                                >
                                    <span>{{ t('msg_storefront') }}</span>
                                    <ExternalLink class="w-3.5 h-3.5 text-slate-400" />
                                </Link>

                                <Link
                                    v-if="activeConversation.booking"
                                    :href="route('bookings.show', activeConversation.booking.reference)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-brand-orange-500/10 hover:bg-brand-orange-500/20 text-brand-orange-400 border border-brand-orange-500/20 transition-colors flex items-center gap-1.5"
                                >
                                    <Calendar class="w-3.5 h-3.5" />
                                    <span>{{ t('msg_booking_ref', { reference: activeConversation.booking.reference }) }}</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Messages Thread Scroll Area -->
                        <div ref="messagesContainer" class="flex-1 overflow-y-auto p-6 space-y-4">
                            <!-- Empty conversation start -->
                            <div v-if="localMessages.length === 0" class="text-center py-12">
                                <div class="w-12 h-12 rounded-2xl bg-brand-teal-500/10 text-brand-teal-400 flex items-center justify-center mx-auto mb-3">
                                    <MessageSquare class="w-6 h-6" />
                                </div>
                                <h4 class="text-sm font-bold text-white">{{ t('msg_thread_start_title') }}</h4>
                                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                    {{ t('msg_thread_start_desc') }}
                                </p>
                            </div>

                            <!-- Messages Loop -->
                            <div
                                v-for="msg in localMessages"
                                :key="msg.id"
                                :class="[
                                    'flex flex-col',
                                    msg.is_me ? 'items-end' : 'items-start'
                                ]"
                            >
                                <div class="max-w-[80%] sm:max-w-[70%]">
                                    <!-- Sender label if partner -->
                                    <span v-if="!msg.is_me" class="text-[10px] font-bold text-slate-400 ml-1 mb-1 block">
                                        {{ msg.sender_name }}
                                    </span>

                                    <!-- Bubble Container -->
                                    <div
                                        :class="[
                                            'p-4 rounded-3xl text-xs leading-relaxed shadow-lg',
                                            msg.is_me 
                                                ? 'bg-gradient-to-r from-[#0E6E85] to-[#128ba7] text-white rounded-br-sm' 
                                                : 'bg-[#0F1720] border border-white/10 text-slate-200 rounded-bl-sm'
                                        ]"
                                    >
                                        <p class="whitespace-pre-wrap">{{ msg.body }}</p>

                                        <!-- Attachment Preview -->
                                        <div v-if="msg.attachment_url" class="mt-2.5 pt-2 border-t border-white/10">
                                            <a :href="msg.attachment_url" target="_blank" class="inline-flex items-center gap-1.5 text-white/90 hover:underline font-bold text-[11px]">
                                                <Paperclip class="w-3.5 h-3.5" />
                                                <span>{{ t('msg_view_attachment') }}</span>
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Time & Read Status -->
                                    <div :class="['flex items-center gap-1 text-[10px] text-slate-500 mt-1', msg.is_me ? 'justify-end mr-1' : 'ml-1']">
                                        <span>{{ msg.created_at }}</span>
                                        <template v-if="msg.is_me">
                                            <CheckCheck v-if="msg.is_read" class="w-3.5 h-3.5 text-brand-cyan-400" />
                                            <Check v-else class="w-3.5 h-3.5 text-slate-500" />
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Message Input Form -->
                        <div class="p-4 border-t border-white/10 bg-[#070D12]">
                            <form @submit.prevent="sendMessage" class="flex items-end gap-3">
                                <!-- Attachment Button & Hidden File Input -->
                                <label class="p-2.5 rounded-2xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-400 hover:text-white cursor-pointer transition-colors flex-shrink-0">
                                    <Paperclip class="w-5 h-5" />
                                    <input
                                        ref="fileInput"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,application/pdf"
                                        class="hidden"
                                        @change="handleFileChange"
                                    />
                                </label>

                                <!-- Text Input -->
                                <div class="flex-1 relative">
                                    <textarea
                                        v-model="messageBody"
                                        rows="1"
                                        :placeholder="t('msg_input_placeholder')"
                                        class="w-full px-4 py-3 bg-white/[0.04] border border-white/10 rounded-2xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-teal-500 resize-none transition-colors max-h-32"
                                        @keydown.enter.exact.prevent="sendMessage"
                                    ></textarea>
                                    <div v-if="attachmentFile" class="text-[10px] text-brand-cyan-400 mt-1 flex items-center gap-1">
                                        <Paperclip class="w-3 h-3" />
                                        <span>{{ t('msg_attachment_ready', { name: attachmentFile.name }) }}</span>
                                    </div>
                                    <div v-if="sendError" class="text-[10px] text-rose-400 mt-1 flex items-center gap-1">
                                        <AlertCircle class="w-3 h-3" />
                                        <span>{{ sendError }}</span>
                                    </div>
                                </div>

                                <!-- Send Button -->
                                <button
                                    type="submit"
                                    :disabled="isSending || (!messageBody.trim() && !attachmentFile)"
                                    class="p-3 rounded-2xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-amber-600 text-white font-bold disabled:opacity-40 disabled:cursor-not-allowed shadow-lg transition-transform active:scale-95 flex-shrink-0"
                                >
                                    <Send class="w-5 h-5" />
                                </button>
                            </form>
                        </div>
                    </template>

                    <!-- Empty state if no conversation selected -->
                    <div v-else class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                        <div class="w-16 h-16 rounded-3xl bg-white/[0.04] border border-white/10 flex items-center justify-center mb-4">
                            <MessageSquare class="w-8 h-8 text-slate-500" />
                        </div>
                        <h3 class="text-base font-bold text-white">{{ t('msg_select_title') }}</h3>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm">
                            {{ t('msg_select_desc') }}
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
