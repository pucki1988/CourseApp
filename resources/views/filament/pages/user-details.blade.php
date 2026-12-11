<x-filament-panels::page>
    @php
        $recentTokens = $this->getRecentTokens();
        $walletNames = $this->walletNames();
    @endphp

    @include('filament.detail-layout-styles')
    <div class="detail-layout">
        <x-filament::section heading="Benutzer">
            <x-slot name="afterHeader">
                <x-filament::badge>{{ $user->loyaltyAccount?->balance() ?? 0 }} Punkte</x-filament::badge>

                {{ $this->getAction('loyaltyTransactions') }}
            </x-slot>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                    <dd class="mt-1 text-sm">
                    <x-filament::badge>
                            {{ $user->name }}
                    </x-filament::badge>
                    
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">E-Mail</dt>
                    <dd class="mt-1 text-sm">
                    <x-filament::badge>
                            {{ $user->email }}
                    </x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">News-Empfang</dt>
                    <dd class="mt-1">
                        <x-filament::badge :color="$user->receives_news ? 'success' : 'danger'">
                            {{ $user->receives_news ? 'Aktiv' : 'Deaktiviert' }}
                        </x-filament::badge>
                    </dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Check-in-Token">
            <x-slot name="afterHeader">
                {{ $this->getAction('rotateCheckinToken') }}
            </x-slot>

            @if ($user->checkinToken)
                <div class="detail-layout__badges">
                    <code>{{ $user->checkinToken->token }}</code>
                    <x-filament::badge color="success">Aktiv</x-filament::badge>
                    <span class="text-sm text-gray-500">{{ $user->checkinToken->created_at?->format('d.m.Y H:i') }}</span>
                </div>
            @else
                <p class="text-sm text-gray-500">Kein aktiver Token</p>
            @endif

            @if ($recentTokens->count() > 1)
                <details class="detail-layout__separated">
                    <summary class="cursor-pointer text-sm font-medium">
                        Token-Verlauf ({{ $recentTokens->count() }})
                    </summary>
                    <div>
                        @foreach ($recentTokens as $token)
                            <div class="detail-layout__list-entry detail-layout__badges">
                                <x-filament::badge :color="$token->revoked_at ? 'danger' : 'success'">
                                    {{ $token->revoked_at ? 'Widerrufen' : 'Aktiv' }}
                                </x-filament::badge>
                                <code>{{ $token->token }}</code>
                                <span class="text-gray-500">
                                    {{ ($token->revoked_at ?? $token->created_at)?->format('d.m.Y H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </x-filament::section>

        <x-filament::section heading="Mitglied">
            <x-slot name="afterHeader">
                @if ($this->getAction('assignMember')->isVisible())
                    {{ $this->getAction('assignMember') }}
                @endif
                @if ($this->getAction('unassignMember')->isVisible())
                    {{ $this->getAction('unassignMember') }}
                @endif
            </x-slot>

            @if ($user->member)
                <p>{{ $user->member->first_name }} {{ $user->member->last_name }}</p>
            @else
                <p class="text-sm text-gray-500">Kein Mitglied zugeordnet.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Rollen und Berechtigungen">
            <x-slot name="afterHeader">
                {{ $this->getAction('updateAccess') }}
            </x-slot>

            <div class="detail-layout">
                <div>
                    <h3 class="text-sm font-medium">Rollen</h3>
                    <div class="detail-layout__badges detail-layout__compact-top">
                        @forelse ($user->roles as $role)
                            <x-filament::badge>{{ $role->name }}</x-filament::badge>
                        @empty
                            <span class="text-sm text-gray-500">Keine Rollen</span>
                        @endforelse
                    </div>

                    @foreach ($user->roles as $role)
                        @if ($role->permissions->isNotEmpty())
                            <details class="detail-layout__compact-top">
                                <summary class="cursor-pointer text-sm">{{ $role->name }} – Rollenberechtigungen</summary>
                                <div class="detail-layout__badges detail-layout__compact-top">
                                    @foreach ($role->permissions as $permission)
                                        <x-filament::badge color="gray">{{ $permission->name }}</x-filament::badge>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    @endforeach
                </div>

                <div>
                    <h3 class="text-sm font-medium">Zusätzliche direkte Berechtigungen</h3>
                    <div class="detail-layout__badges detail-layout__compact-top">
                        @forelse ($user->permissions as $permission)
                            <x-filament::badge color="gray">{{ $permission->name }}</x-filament::badge>
                        @empty
                            <span class="text-sm text-gray-500">Keine direkten Berechtigungen</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-filament::section>

        <div class="detail-layout__pair">
        <x-filament::section heading="Wallets">
            @if ($this->getAction('refreshWalletBalances')->isVisible())
                <x-slot name="afterHeader">
                    {{ $this->getAction('refreshWalletBalances') }}
                </x-slot>
            @endif

            @if (count($walletNames))
                <div class="detail-layout__badges">
                    @foreach ($walletNames as $walletName)
                        <x-filament::badge>{{ $walletName }}</x-filament::badge>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">Keine Wallets vorhanden.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Web Push">
            @if ($this->getAction('sendTestPush')->isVisible())
                <x-slot name="afterHeader">
                    {{ $this->getAction('sendTestPush') }}
                </x-slot>
            @endif

            @php($pushCount = $user->pushSubscriptions()->count())
            @if ($pushCount)
                <x-filament::badge color="success">
                    {{ $pushCount }} aktives Abonnement{{ $pushCount === 1 ? '' : 'e' }}
                </x-filament::badge>
            @else
                <x-filament::badge color="gray">Keine Abonnements</x-filament::badge>
            @endif
        </x-filament::section>
        </div>

        <div>
            <x-filament::button
                tag="a"
                :href="\App\Filament\Pages\UserManagement::getUrl(['activeTab' => 'users'])"
                color="gray"
                outlined
            >
                Zurück zur Userverwaltung
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
