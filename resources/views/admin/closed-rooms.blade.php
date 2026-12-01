<x-layouts::app :title="__('Salles fermées')">
    <section class="w-full space-y-6">
        <x-flash />

        <div>
            <x-ui.heading size="xl">{{ __('Salles fermées') }}</x-ui.heading>
            <x-ui.text class="mt-1">
                {{ __('Une salle fermée ne peut plus être choisie pour programmer ou déplacer un cours.') }}
            </x-ui.text>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
            <div class="order-2 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm lg:order-1 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
                    <x-ui.heading size="lg">{{ __('Salles actuellement fermées') }}</x-ui.heading>
                    <x-ui.badge>{{ $closedRooms->count() }}</x-ui.badge>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($closedRooms as $closedRoom)
                        <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <x-ui.text class="font-medium">{{ $closedRoom->room }}</x-ui.text>
                                <x-ui.text size="sm" class="mt-1">{{ $closedRoom->reason }}</x-ui.text>
                            </div>

                            <form method="POST" action="{{ route('admin.closed-rooms.destroy', $closedRoom) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button size="sm" variant="danger" type="submit">{{ __('Rouvrir') }}</x-ui.button>
                            </form>
                        </div>
                    @empty
                        <div class="px-6 py-10 text-center">
                            <x-ui.text>{{ __('Aucune salle fermée.') }}</x-ui.text>
                        </div>
                    @endforelse
                </div>
            </div>

            <form method="POST" action="{{ route('admin.closed-rooms.store') }}" class="order-1 h-fit space-y-4 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm lg:order-2 dark:border-zinc-700 dark:bg-zinc-900">
                @csrf
                <x-ui.heading size="lg">{{ __('Fermer une salle') }}</x-ui.heading>
                <x-ui.text size="sm">
                    {{ __('Les professeurs ne pourront plus programmer de cours dans cette salle.') }}
                </x-ui.text>

                @if ($openRooms->isEmpty())
                    <x-ui.callout variant="info" :heading="__('Toutes les salles sont déjà fermées.')" />
                @else
                    <x-ui.field>
                        <x-ui.label for="room">{{ __('Salle') }}</x-ui.label>
                        <x-ui.select name="room">
                            <x-ui.option value="">{{ __('Choisir une salle') }}</x-ui.option>
                            @foreach ($openRooms as $room)
                                <x-ui.option value="{{ $room->value }}" :selected="old('room') === $room->value">
                                    {{ $room->value }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field>
                        <x-ui.label for="reason">{{ __('Motif') }}</x-ui.label>
                        <x-ui.input name="reason" :value="old('reason')" maxlength="255" placeholder="{{ __('Ex. Travaux, panne, inondation') }}" />
                    </x-ui.field>

                    <x-ui.button type="submit" variant="primary" class="w-full">
                        {{ __('Fermer la salle') }}
                    </x-ui.button>
                @endif
            </form>
        </div>
    </section>
</x-layouts::app>
