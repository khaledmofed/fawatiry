<x-app-layout>
    <x-slot name="header">
        <x-clay.page-header :title="__('Company settings')" />
    </x-slot>

    <x-flash />

    <x-clay.card class="max-w-3xl">
        <form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')
            <div>
                <x-input-label for="company_name" :value="__('Company name')" />
                <x-text-input id="company_name" name="company_name" class="mt-1 block w-full" :value="old('company_name', $settings->company_name)" />
                <x-input-error :messages="$errors->get('company_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="address" :value="__('Address')" />
                <textarea id="address" name="address" rows="3" class="mt-1 block w-full rounded-clay border border-clay-hairline bg-clay-canvas px-4 py-3 text-sm text-clay-ink shadow-sm focus:border-clay-ink focus:outline-none focus:ring-2 focus:ring-clay-teal/20">{{ old('address', $settings->address) }}</textarea>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <x-input-label for="vat_number" :value="__('VAT')" />
                    <x-text-input id="vat_number" name="vat_number" class="mt-1 block w-full" :value="old('vat_number', $settings->vat_number)" />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Phone')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $settings->phone)" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $settings->email)" />
                </div>
                <div>
                    <x-input-label for="default_currency" :value="__('Default currency')" />
                    <x-text-input id="default_currency" name="default_currency" maxlength="3" class="mt-1 block w-full uppercase" :value="old('default_currency', $settings->default_currency)" required />
                </div>
                <div>
                    <x-input-label for="default_tax_rate" :value="__('Default tax %')" />
                    <x-text-input id="default_tax_rate" name="default_tax_rate" type="number" step="0.01" class="mt-1 block w-full" :value="old('default_tax_rate', $settings->default_tax_rate)" />
                </div>
            </div>
            <div class="grid gap-6 sm:grid-cols-3">
                <div>
                    <x-input-label for="logo" :value="__('Logo')" />
                    <input id="logo" name="logo" type="file" accept="image/*" class="mt-2 block w-full text-sm text-clay-body file:rounded-clay file:bg-clay-surface-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold" />
                    @if ($settings->logo_path)
                        <img src="{{ \App\Support\PublicStorage::url($settings->logo_path) }}" class="mt-3 h-16 rounded-clay-lg border border-clay-hairline object-contain" alt="">
                    @endif
                </div>
                <div>
                    <x-input-label for="signature" :value="__('Signature')" />
                    <input id="signature" name="signature" type="file" accept="image/*" class="mt-2 block w-full text-sm text-clay-body file:rounded-clay file:bg-clay-surface-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold" />
                    @if ($settings->signature_path)
                        <img src="{{ \App\Support\PublicStorage::url($settings->signature_path) }}" class="mt-3 h-16 rounded-clay-lg border border-clay-hairline object-contain" alt="">
                    @endif
                </div>
                <div>
                    <x-input-label for="stamp" :value="__('Stamp')" />
                    <input id="stamp" name="stamp" type="file" accept="image/*" class="mt-2 block w-full text-sm text-clay-body file:rounded-clay file:bg-clay-surface-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold" />
                    @if ($settings->stamp_path)
                        <img src="{{ \App\Support\PublicStorage::url($settings->stamp_path) }}" class="mt-3 h-16 rounded-clay-lg border border-clay-hairline object-contain" alt="">
                    @endif
                </div>
            </div>
            @php
                $bankFields = \App\Support\BankDetails::fields();
                $bankAccounts = old('bank_accounts', $settings->bank_accounts ?? []);
                $bankAccounts = is_array($bankAccounts) ? array_values($bankAccounts) : [];
            @endphp
            <div
                class="space-y-4 border-t border-clay-hairline pt-6"
                x-data="{
                    accounts: @js($bankAccounts),
                    max: {{ \App\Support\BankDetails::MAX_ACCOUNTS }},
                    add() { if (this.accounts.length < this.max) this.accounts.push({}); },
                    remove(i) { this.accounts.splice(i, 1); },
                }"
            >
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-clay-ink">{{ __('Bank details for payment') }}</h3>
                        <p class="text-xs text-clay-muted">{{ __('Shown at the bottom of every invoice. Leave a field empty to hide it. Add a second account for another currency (e.g. GBP and EUR).') }}</p>
                    </div>
                    <button type="button" @click="add()" x-show="accounts.length < max"
                        class="shrink-0 rounded-clay border border-clay-hairline bg-white px-3 py-1.5 text-xs font-semibold text-clay-ink hover:bg-slate-50">
                        + {{ __('Add bank account') }}
                    </button>
                </div>

                <template x-if="accounts.length === 0">
                    <p class="rounded-clay bg-slate-50 px-4 py-3 text-sm text-clay-muted">{{ __('No bank accounts yet.') }}</p>
                </template>

                <template x-for="(account, i) in accounts" :key="i">
                    <div class="rounded-clay-lg border border-clay-hairline p-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <span class="text-sm font-semibold text-clay-ink" x-text="'{{ __('Account') }} ' + (i + 1)"></span>
                            <button type="button" @click="remove(i)" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Remove') }}</button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-clay-muted">{{ __('Account title (optional, e.g. STERLING ACCOUNT - £GBP)') }}</label>
                                <input type="text" maxlength="255" :name="`bank_accounts[${i}][label]`" x-model="account.label"
                                    class="block w-full rounded-clay border border-clay-hairline bg-white px-3 py-2 text-sm shadow-sm" />
                            </div>
                            @foreach ($bankFields as $key => $label)
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-clay-muted">{{ $label }}</label>
                                    <input type="text" maxlength="255" :name="`bank_accounts[${i}][{{ $key }}]`" x-model="account.{{ $key }}"
                                        class="block w-full rounded-clay border border-clay-hairline bg-white px-3 py-2 text-sm shadow-sm" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </template>
                <x-input-error :messages="$errors->get('bank_accounts')" class="mt-2" />
            </div>
            <div class="flex justify-end">
                <x-primary-button>{{ __('Save settings') }}</x-primary-button>
            </div>
        </form>
    </x-clay.card>
</x-app-layout>
