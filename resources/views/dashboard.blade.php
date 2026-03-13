<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Messages') }}
        </h2>
    </x-slot>

    <div class="py-6" x-data="messagingApp({{ $currentUser->id }})">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="flex h-[600px]">
                    <!-- Users List Sidebar -->
                    <div class="w-1/3 border-r border-gray-200 overflow-y-auto">
                        <div class="p-4 border-b border-gray-200">
                            <h3 class="font-semibold text-lg">Users</h3>
                        </div>
                        <div class="divide-y divide-gray-200">
                            @foreach($users as $user)
                                @if($user->id !== $currentUser->id)
                                    <button
                                        @click="selectUser({{ $user->id }}, '{{ $user->name }}')"
                                        :class="{'bg-blue-50': selectedUserId === {{ $user->id }}}"
                                        class="w-full text-left p-4 hover:bg-gray-50 transition-colors"
                                    >
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                                <p class="text-sm text-gray-500">{{ $user->email }}</p>
                                            </div>
                                            <span
                                                x-show="unreadCounts[{{ $user->id }}] > 0"
                                                x-text="unreadCounts[{{ $user->id }}]"
                                                class="bg-blue-500 text-white text-xs font-bold rounded-full h-6 w-6 flex items-center justify-center"
                                            ></span>
                                        </div>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <!-- Messages Area -->
                    <div class="w-2/3 flex flex-col">
                        <!-- Conversation Header -->
                        <div x-show="selectedUserId" class="p-4 border-b border-gray-200">
                            <h3 class="font-semibold text-lg" x-text="selectedUserName"></h3>
                        </div>

                        <!-- No User Selected State -->
                        <div x-show="!selectedUserId" class="flex-1 flex items-center justify-center text-gray-400">
                            <p>Select a user to start messaging</p>
                        </div>

                        <!-- Messages Container -->
                        <div x-show="selectedUserId" class="flex-1 overflow-y-auto p-4 space-y-4" x-ref="messagesContainer">
                            <template x-for="message in messages" :key="message.id">
                                <div :class="message.sender.id === currentUserId ? 'flex justify-end' : 'flex justify-start'">
                                    <div :class="message.sender.id === currentUserId ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-900'" class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg">
                                        <p class="text-sm font-semibold mb-1" x-text="message.sender.name"></p>
                                        <p x-text="message.message"></p>
                                        <p class="text-xs mt-1 opacity-75" x-text="formatTime(message.created_at)"></p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Message Input -->
                        <div x-show="selectedUserId" class="p-4 border-t border-gray-200">
                            <form @submit.prevent="sendMessage" class="flex gap-2">
                                <input
                                    type="text"
                                    x-model="newMessage"
                                    x-ref="messageInput"
                                    placeholder="Type a message..."
                                    class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :disabled="sending"
                                />
                                <button
                                    type="submit"
                                    :disabled="!newMessage.trim() || sending"
                                    class="px-6 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 disabled:bg-gray-300 disabled:cursor-not-allowed transition-colors"
                                >
                                    <span x-show="!sending">Send</span>
                                    <span x-show="sending">Sending...</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function messagingApp(currentUserId) {
            return {
                currentUserId: currentUserId,
                selectedUserId: null,
                selectedUserName: '',
                messages: [],
                newMessage: '',
                sending: false,
                unreadCounts: {},

                init() {
                    this.initializeEcho();
                    this.loadUnreadCounts();
                },

                initializeEcho() {
                    const channel = window.Echo.private(`user.${this.currentUserId}`);

                    channel.listen('.message.sent', (event) => {
                        if (this.selectedUserId === event.sender.id) {
                            this.messages.push(event);
                            this.$nextTick(() => this.scrollToBottom());
                        } else {
                            this.unreadCounts[event.sender.id] = (this.unreadCounts[event.sender.id] || 0) + 1;
                        }
                    });

                    channel.error((error) => {
                        console.error('WebSocket error:', error);
                    });
                },

                async selectUser(userId, userName) {
                    this.selectedUserId = userId;
                    this.selectedUserName = userName;
                    this.messages = [];

                    try {
                        const response = await fetch(`/messages/conversation/${userId}`);
                        const data = await response.json();
                        this.messages = data.messages;
                        this.unreadCounts[userId] = 0;
                        this.$nextTick(() => this.scrollToBottom());
                    } catch (error) {
                        console.error('Error loading conversation:', error);
                    }
                },

                async sendMessage() {
                    if (!this.newMessage.trim() || this.sending) return;

                    this.sending = true;
                    const messageText = this.newMessage;
                    this.newMessage = '';

                    try {
                        const response = await fetch('/messages/send', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({
                                recipient_id: this.selectedUserId,
                                message: messageText
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.messages.push(data.message);
                            this.$nextTick(() => this.scrollToBottom());
                        }
                    } catch (error) {
                        console.error('Error sending message:', error);
                        this.newMessage = messageText;
                    } finally {
                        this.sending = false;
                        // Return focus to message input
                        this.$nextTick(() => {
                            if (this.$refs.messageInput) {
                                this.$refs.messageInput.focus();
                            }
                        });
                    }
                },

                async loadUnreadCounts() {
                    @foreach($unreadMessages as $message)
                        this.unreadCounts[{{ $message->sender_id }}] = (this.unreadCounts[{{ $message->sender_id }}] || 0) + 1;
                    @endforeach
                },

                scrollToBottom() {
                    const container = this.$refs.messagesContainer;
                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                },

                formatTime(timestamp) {
                    const date = new Date(timestamp);
                    return date.toLocaleString('en-US', {
                        hour: 'numeric',
                        minute: 'numeric',
                        hour12: true
                    });
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
