<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="font-bold text-xl text-gray-900 leading-tight">
                    {{ __('In-App Notification Center') }}
                </h2>
                @if ($unreadCount > 0)
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-red-100 text-red-800 border border-red-200">
                        {{ $unreadCount }} Unread
                    </span>
                @else
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">
                        All Read
                    </span>
                @endif
            </div>

            @if ($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 hover:bg-gray-50 shadow-sm transition">
                        Mark All as Read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm rounded shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="divide-y divide-gray-100">
                    @forelse ($notifications as $notification)
                        <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 transition hover:bg-gray-50/80 {{ ! $notification->is_read ? 'bg-indigo-50/40' : '' }}">
                            <div class="flex items-start gap-3.5 flex-1">
                                <!-- Type Icon / Pill -->
                                <div class="mt-0.5">
                                    @if ($notification->type === 'EXCEPTION_ALERT')
                                        <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center font-bold text-sm">&#9888;</div>
                                    @elseif ($notification->type === 'DELAY_WARNING')
                                        <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">&#9200;</div>
                                    @elseif ($notification->type === 'EXCEPTION_RESOLVED')
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-sm">&#10003;</div>
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-sm">&#128230;</div>
                                    @endif
                                </div>

                                <div class="space-y-1 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="text-sm font-bold {{ ! $notification->is_read ? 'text-indigo-950 font-black' : 'text-gray-900' }}">
                                            {{ $notification->title }}
                                        </h4>
                                        <span class="px-2 py-0.5 text-[10px] font-mono font-semibold rounded bg-gray-100 text-gray-700">
                                            {{ $notification->type }}
                                        </span>
                                        @if (! $notification->is_read)
                                            <span class="w-2 h-2 rounded-full bg-indigo-600 inline-block"></span>
                                        @endif
                                    </div>

                                    <p class="text-xs text-gray-600 leading-relaxed">{{ $notification->message }}</p>

                                    <div class="flex items-center gap-4 text-[11px] text-gray-400 pt-1">
                                        <span>{{ $notification->created_at->diffForHumans() }} ({{ $notification->created_at->format('d M Y, H:i') }})</span>
                                        @if ($notification->shipment)
                                            <a href="{{ route('shipments.show', $notification->shipment_id) }}" class="text-indigo-600 font-semibold hover:underline">
                                                View Shipment #{{ $notification->shipment->shipment_number }} &rarr;
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if (! $notification->is_read)
                                <div class="sm:self-center">
                                    <form action="{{ route('notifications.read', $notification) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 text-xs text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded border border-indigo-200 font-semibold transition whitespace-nowrap">
                                            Mark Read
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-12 text-sm text-gray-500">
                            No notifications available in your inbox.
                        </div>
                    @endforelse
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $notifications->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
