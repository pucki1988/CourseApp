<x-filament-panels::page>
    @include('filament.detail-layout-styles')
    <div class="detail-layout">
        <x-filament::section heading="Mitglied">
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'Name' => trim($member->first_name . ' ' . $member->last_name),
                    'Geburtsdatum' => $member->birth_date ? $member->birth_date->format('d.m.Y') . ' (' . $member->birth_date->age . ')' : '-',
                    'Geschlecht' => match ($member->gender) { 'male' => 'männlich', 'female' => 'weiblich', 'diverse' => 'divers', default => '-' },
                    'Straße' => $member->street ?: '-',
                    'Ort' => trim($member->zip_code . ' ' . $member->city) ?: '-',
                    'User' => $member->user?->name ?? '-',
                    'Eintritt' => $member->entry_date?->format('d.m.Y') ?? '-',
                    'Mitgliedsnummer' => $member->external_id ?? '-',
                    'Ausgetreten am' => $member->left_at?->format('d.m.Y') ?? '-',
                    'Verstorben am' => $member->deceased_at?->format('d.m.Y') ?? '-',
                ] as $label => $value)
                    <div>
                        <dt class="text-sm font-medium text-gray-500">{{ $label }}</dt>
                        <dd class="mt-1 text-sm">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <div class="detail-layout__pair">
        <x-filament::section heading="Gruppen">
            <div class="detail-layout__badges">
                @forelse ($member->groups as $group)
                    <x-filament::badge>{{ $group->name }}</x-filament::badge>
                @empty
                    <p class="text-sm text-gray-500">Keine Gruppen zugeordnet.</p>
                @endforelse
            </div>
        </x-filament::section>

        <x-filament::section heading="Sparten">
            <div class="detail-layout__badges">
                @forelse ($member->departments as $department)
                    <x-filament::badge>{{ $department->name }}</x-filament::badge>
                @empty
                    <p class="text-sm text-gray-500">Keine Sparten zugeordnet.</p>
                @endforelse
            </div>
        </x-filament::section>
        </div>

        <x-filament::section heading="Familien">
            @forelse ($member->families as $family)
                <div class="detail-layout__list-entry">
                    <p class="font-medium">{{ $family->name }} ({{ $family->members->count() }} Mitglieder)</p>
                    @foreach ($family->members as $familyMember)
                        <p class="text-sm">
                            <a class="text-primary-600" href="{{ \App\Filament\Pages\MemberDetails::getUrl(['member' => $familyMember]) }}">
                                {{ $familyMember->first_name }} {{ $familyMember->last_name }}
                            </a>
                        </p>
                    @endforeach
                </div>
            @empty
                <p class="text-sm text-gray-500">Keine Familienzugehörigkeit.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section heading="Verträge">
            @forelse ($member->memberships->filter(fn ($membership) => $membership->pivot && $membership->pivot->left_at === null) as $membership)
                <div class="detail-layout__list-entry">
                    <p class="font-medium">{{ $membership->type?->name ?? '-' }}</p>
                    <p class="text-gray-500">
                        {{ $membership->billing_interval_label }} · {{ number_format($membership->calculated_amount ?? $membership->type?->base_amount ?? 0, 2, ',', '.') }} €
                        @if ($membership->payer)
                            · Zahler: {{ $membership->payer->first_name }} {{ $membership->payer->last_name }}
                        @endif
                    </p>
                </div>
            @empty
                <p class="text-sm text-gray-500">Keine aktiven Verträge.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section heading="Status-Historie">
            @forelse ($member->statusHistory as $history)
                <div class="detail-layout__list-entry detail-layout__badges">
                    <x-filament::badge>
                        {{ match ($history->action) { 'joined' => 'Beigetreten', 'exited' => 'Ausgetreten', 'reactivated' => 'Reaktiviert', 'deceased' => 'Verstorben', default => $history->action } }}
                    </x-filament::badge>
                    <span>{{ $history->action_date?->format('d.m.Y') ?? '-' }}</span>
                    <span>{{ $history->note }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Keine Status-Historie vorhanden.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section heading="Bankverbindungen">
            @forelse ($member->bankAccounts as $account)
                <div class="detail-layout__list-entry">
                    <p class="font-medium">{{ $account->account_holder }}</p>
                    <p class="text-gray-500">
                        {{ $account->iban ? substr($account->iban, 0, 4) . ' **** **** ' . substr($account->iban, -4) : '-' }}
                        @if ($account->bic) · BIC: {{ $account->bic }} @endif
                        @if ($account->mandate_reference) · Mandat: {{ $account->mandate_reference }} @endif
                    </p>
                    @if ($account->is_default) <x-filament::badge color="success">Standard</x-filament::badge> @endif
                    @if ($account->status !== 'active') <x-filament::badge color="danger">{{ $account->status }}</x-filament::badge> @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Keine Bankverbindungen hinterlegt.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section heading="Karten">
            @forelse ($member->cards as $card)
                <div class="detail-layout__list-entry">
                    <p>Kartenkennung: {{ $card->checkinToken?->token ?? '-' }}</p>
                    <x-filament::badge :color="$card->active ? 'success' : 'danger'">{{ $card->active ? 'aktiv' : 'gesperrt' }}</x-filament::badge>
                    <p>Gesperrt am: {{ $card->revoked_at?->format('d.m.Y H:i') ?? '-' }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">Keine Karten vorhanden.</p>
            @endforelse
        </x-filament::section>

        <div class="detail-layout__badges">
            <x-filament::button tag="a" :href="route('member_management.members.show', $member)" color="gray">
                In bisheriger Ansicht bearbeiten
            </x-filament::button>
            <x-filament::button tag="a" :href="\App\Filament\Pages\MemberManagement::getUrl()" color="gray" outlined>
                Zurück zu den Mitgliedern
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
