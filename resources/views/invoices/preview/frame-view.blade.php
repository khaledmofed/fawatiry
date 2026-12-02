@php
    /** @var array<string, string> $theme */
    $t = $theme;
    $heroDark = in_array($themeSlug ?? '', ['corporate-blue', 'creative-agency', 'luxury-black-gold', 'dark-modern', 'premium-gold'], true);
    $pc = \App\Support\InvoicePreviewThemes::pdfColors($themeSlug ?? 'clean-white');
@endphp

<div class="{{ $t['wrap'] }} px-6 py-8 sm:px-10 sm:py-10" style="{{ $pc['wrapStyle'] }}" :dir="invoice.direction">

    {{-- TOP BAR: logo + invoice title + number/status --}}
    <div class="{{ $t['topBar'] }}">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 flex-1 items-start gap-4">
                <div x-show="isVisible('logo')" class="relative flex h-[4.5rem] w-[4.5rem] shrink-0 items-center justify-center overflow-hidden rounded-xl border border-black/10 bg-white/90 shadow-sm ring-1 ring-black/5">
                    <template x-if="company.logo_url">
                        <img
                            :src="company.logo_url"
                            alt=""
                            class="max-h-full max-w-full object-contain"
                            :style="logoImageStyle()"
                            draggable="false"
                        />
                    </template>
                    <template x-if="!company.logo_url">
                        <span class="px-2 text-center text-[10px] font-semibold uppercase leading-tight text-slate-400">Logo</span>
                    </template>
                    <div
                        class="absolute bottom-0.5 end-0.5 cursor-grab rounded bg-black/55 px-1 text-[9px] font-bold text-white shadow"
                        title="{{ __('Nudge logo position') }}"
                        @pointerdown.stop="logoPointerDown($event)"
                    >⇄</div>
                    <input type="file" x-ref="logoFile" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif" @change="uploadLogoFile($event)" />
                </div>
                <div class="min-w-0">
                    <p x-show="isVisible('eyebrow')" class="mb-1 text-[11px] font-semibold uppercase tracking-wider {{ $heroDark ? 'text-white/70' : $t['sectionTitle'] }}" x-text="document.custom.eyebrow || strings.invoice"></p>
                    <h1 x-show="isVisible('title')" class="{{ $t['title'] }}" x-text="document.custom.title || strings.invoice"></h1>
                </div>
            </div>
            <div class="text-start sm:text-end {{ $heroDark ? 'text-white' : '' }}">
                <p class="text-sm" x-show="isVisible('number')"><span class="opacity-70">{{ __('Invoice No.') }}:</span> <span x-text="invoice.number" class="font-mono text-base font-bold"></span></p>
                <div class="mt-2 inline-flex" x-show="isVisible('status')">
                    <span class="{{ $t['badgeWrap'] }}" :class="badgeVariantClass()" x-text="statusLabel()"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- TWO COLUMNS: From + Invoice Details | Bill To --}}
    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <div class="space-y-4">
            {{-- From --}}
            <div x-show="isVisible('from')">
                <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('From') }}</p>
                <div class="min-w-0 space-y-1 text-sm">
                    <p class="text-base font-bold leading-snug" x-text="company.name"></p>
                    <p class="whitespace-pre-line opacity-90" x-text="company.address || '—'"></p>
                    <p class="opacity-90" x-show="company.phone" x-text="company.phone"></p>
                    <p class="opacity-90" x-show="company.email" x-text="company.email"></p>
                    <p class="text-xs opacity-75" x-show="company.vat_number">{{ __('VAT') }}: <span x-text="company.vat_number"></span></p>
                </div>
            </div>
            {{-- Invoice details --}}
            <div x-show="isVisible('details')">
                <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Invoice details') }}</p>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                    <div class="border-b border-black/5 pb-2">
                        <dt class="opacity-70">{{ __('Issue date') }}</dt>
                        <dd class="font-medium" x-text="invoice.invoice_date || '—'"></dd>
                    </div>
                    <div class="border-b border-black/5 pb-2">
                        <dt class="opacity-70">{{ __('Due date') }}</dt>
                        <dd class="font-medium" x-text="invoice.due_date || '—'"></dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Bill To --}}
        <div x-show="isVisible('bill_to')" class="{{ $t['clientCard'] }}" style="{{ $pc['cardStyle'] }}">
            <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Bill to') }}</p>
            <template x-if="client">
                <div class="space-y-1 text-sm">
                    <p class="font-semibold" x-show="client.name && isVisible('bill_name')" x-text="client.name"></p>
                    <p x-show="client.company && isVisible('bill_company')" x-text="client.company"
                        :class="client.name && isVisible('bill_name') ? 'opacity-80' : 'font-semibold'"></p>
                    <p class="whitespace-pre-line opacity-80" x-show="client.address && isVisible('bill_address')" x-text="client.address"></p>
                    <p class="opacity-80" x-show="client.email && isVisible('bill_email')" x-text="client.email"></p>
                    <p class="opacity-80" x-show="client.phone && isVisible('bill_phone')" x-text="client.phone"></p>
                    <p class="text-xs opacity-75" x-show="client.vat_number && isVisible('bill_vat')" x-text="'{{ __('VAT') }}: ' + client.vat_number"></p>
                </div>
            </template>
            <template x-if="!client">
                <p class="text-sm opacity-60">{{ __('No client selected') }}</p>
            </template>
        </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="mt-8 overflow-x-auto" x-show="isVisible('items')">
        @php
            $gb = 'border:1px solid rgba(0,0,0,0.45);';
            $thc = $pc['thStyle'].'; '.$gb.' text-align:center; vertical-align:middle; padding:6px 8px; line-height:1.3;';
            $tdc = $gb.' text-align:center; vertical-align:middle; padding:7px 8px;';
        @endphp
        <table class="{{ $t['table'] }}" style="border-collapse:collapse; table-layout:fixed;">
            <thead>
                <tr>
                    <th class="{{ $t['th'] }}" style="{{ $thc }} width:9%;">{{ __('Item') }}<br>{{ __('NO.') }}</th>
                    <th class="{{ $t['th'] }}" style="{{ $thc }} width:37%;">{{ __('Description') }}</th>
                    <th class="{{ $t['th'] }}" style="{{ $thc }} width:17%;">{{ __('Unit price') }}<br><span x-text="'(' + invoice.currency + (unitLabel() ? '/' + unitLabel() : '') + ')'"></span></th>
                    <th class="{{ $t['th'] }}" style="{{ $thc }} width:14%;">{{ __('QTY.') }}<template x-if="unitLabel()"><span><br><span x-text="'(' + unitLabel() + ')'"></span></span></template></th>
                    <th class="{{ $t['th'] }}" style="{{ $thc }} width:23%;">{{ __('Amount') }}<br><span x-text="'(' + invoice.currency + ')'"></span></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(row, idx) in items" :key="row._k">
                    <tr>
                        <td class="{{ $t['td'] }} tabular-nums" style="{{ $tdc }}" x-text="idx + 1"></td>
                        <td class="{{ $t['td'] }}" style="{{ $tdc }}">
                            <p class="font-medium" x-text="row.name"></p>
                            <p class="mt-0.5 text-xs opacity-60" x-show="row.description" x-text="row.description"></p>
                        </td>
                        <td class="{{ $t['td'] }} tabular-nums" style="{{ $tdc }}" x-text="formatMoney(row.unit_price)"></td>
                        <td class="{{ $t['td'] }} tabular-nums" style="{{ $tdc }}" x-text="formatQty(row.quantity)"></td>
                        <td class="{{ $t['td'] }} font-semibold tabular-nums" style="{{ $tdc }}" x-text="formatMoney(lineTotal(row))"></td>
                    </tr>
                </template>
                <tr x-show="items.length">
                    <td class="{{ $t['td'] }} font-bold tabular-nums" colspan="5" style="{{ $tdc }}"
                        x-text="'{{ __('TOTAL AMOUNT') }}: ' + invoice.currency + ' ' + formatMoney(items.reduce((s, r) => s + lineTotal(r), 0))"></td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- TOTALS --}}
    <div class="{{ $t['totalsBox'] }}" x-show="isVisible('totals')">
        <div class="{{ $t['totalsInner'] }}" style="{{ $pc['totalsStyle'] }}">
            <div class="flex justify-between gap-4" x-show="isVisible('total_subtotal')">
                <span class="opacity-70" x-text="strings.subtotal"></span>
                <span class="tabular-nums font-medium" x-text="formatMoney(invoice.subtotal)"></span>
            </div>
            <div class="flex justify-between gap-4" x-show="isVisible('total_tax')">
                <span class="opacity-70" x-text="strings.tax"></span>
                <span class="tabular-nums font-medium" x-text="formatMoney(invoice.tax_total)"></span>
            </div>
            <div class="flex justify-between gap-4" x-show="isVisible('total_discount')">
                <span class="opacity-70" x-text="strings.discount + (invoice.extra_discount_type === 'percent' && Number(invoice.extra_discount) > 0 ? ' (' + Number(invoice.extra_discount) + '%)' : '')"></span>
                <span class="tabular-nums font-medium" x-text="formatMoney(invoice.discount_total)"></span>
            </div>
            <div class="flex justify-between gap-4" x-show="isVisible('total_shipping')">
                <span class="opacity-70" x-text="strings.shipping"></span>
                <span class="tabular-nums font-medium" x-text="formatMoney(invoice.shipping_total)"></span>
            </div>
            <div class="flex justify-between gap-4 {{ $t['grand'] }}" style="{{ $pc['grandStyle'] }}" x-show="isVisible('total_grand')">
                <span x-text="strings.grand"></span>
                <span class="tabular-nums" x-text="invoice.currency + ' ' + formatMoney(invoice.total)"></span>
            </div>
        </div>
    </div>

    {{-- NOTES --}}
    <div class="{{ $t['notes'] }}" x-show="invoice.notes && isVisible('notes')">
        <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Notes') }}</p>
        <p class="whitespace-pre-line text-sm" x-text="invoice.notes"></p>
    </div>

    {{-- TERMS --}}
    <div class="mt-6" x-show="invoice.terms && isVisible('terms')">
        <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Terms') }}</p>
        <p class="whitespace-pre-line text-sm" x-text="invoice.terms"></p>
    </div>

    {{-- BANK DETAILS --}}
    <div class="mt-6" x-show="showBank()">
        <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Bank details for payment') }}</p>
        {{-- One account: fields in two columns (label: value | label: value) to save height --}}
        <div x-show="bankAccounts().length === 1" class="rounded-lg border border-black/10 text-xs">
            <div x-show="bankAccounts()[0]?.label" class="border-b border-black/10 px-3 py-1.5 font-semibold" x-text="bankAccounts()[0]?.label"></div>
            <div class="grid grid-cols-2">
                <template x-for="row in bankRows()" :key="'one-' + row.key">
                    <div class="flex min-w-0 gap-2 border-b border-black/5 px-3 py-1">
                        <span class="w-28 shrink-0 whitespace-nowrap font-medium opacity-70" x-text="row.label"></span>
                        <span class="min-w-0 break-words font-semibold" style="overflow-wrap:anywhere;" x-text="bankAccounts()[0]?.[row.key] || ''"></span>
                    </div>
                </template>
            </div>
        </div>
        {{-- Several accounts: one column per account --}}
        <div x-show="bankAccounts().length > 1" class="overflow-x-auto rounded-lg border border-black/10">
            <table class="w-full border-collapse text-xs">
                <thead x-show="bankAccounts().some(a => a.label)">
                    <tr class="border-b border-black/10">
                        <th class="px-3 py-1.5"></th>
                        <template x-for="(account, ai) in bankAccounts()" :key="'h' + ai">
                            <th class="px-3 py-1.5 text-start font-semibold" x-text="account.label"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in bankRows()" :key="row.key">
                        <tr class="border-b border-black/5 last:border-b-0">
                            <td class="whitespace-nowrap px-3 py-1 font-medium opacity-70" x-text="row.label"></td>
                            <template x-for="(account, ai) in bankAccounts()" :key="row.key + ai">
                                <td class="px-3 py-1 font-semibold" x-text="account[row.key] || ''"></td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- SIGNATURE + THANK YOU --}}
    <div class="{{ $t['signature'] }}" x-show="isVisible('thank_you') || (!isVisible('parties') && isVisible('signature'))">
        <div class="max-w-md flex-1">
            <div x-show="isVisible('thank_you')">
                <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Thank you') }}</p>
                <p class="text-sm" x-text="document.custom.thank_you"></p>
            </div>
        </div>
        <div class="flex-1 sm:text-end" x-show="!isVisible('parties') && isVisible('signature')">
            <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Signature') }}</p>
            <p class="text-sm font-medium" x-text="document.custom.signature_label"></p>
            <div class="{{ $t['sigLine'] }} mx-auto sm:ms-auto sm:me-0"></div>
        </div>
    </div>

    {{-- SELLER / BUYER STAMPS --}}
    {{-- Two rows (head: title + name, foot: stamp + line) so both signature lines stay level. --}}
    <div class="mt-6 grid grid-cols-2 gap-x-10" x-show="isVisible('parties')">
        <template x-for="side in ['seller', 'buyer']" :key="'head-' + side">
            <div class="min-w-0" :style="isVisible(side) ? '' : 'visibility:hidden'">
                <p class="{{ $t['sectionTitle'] }} mb-1" x-show="isVisible(side + '_title')" x-text="document.custom[side + '_label']"></p>
                <p class="truncate text-sm font-semibold" x-show="isVisible(side + '_name')" x-text="partyName(side)"></p>
            </div>
        </template>
        <template x-for="side in ['seller', 'buyer']" :key="'foot-' + side">
            <div class="min-w-0 self-end" :style="isVisible(side) ? '' : 'visibility:hidden'">
                <div class="mt-2 flex items-end gap-2 overflow-hidden"
                    :style="'height:' + Math.max(partyStampSize('seller'), partyStampSize('buyer')) + 'px'">
                    <div :style="'flex:' + partyStampPos(side) + ' 1 0'"></div>
                    <template x-for="src in (isVisible(side + '_stamp') ? partyImages(side) : [])" :key="src">
                        <img :src="src" alt="" class="w-auto shrink-0 object-contain"
                            :style="'height:' + partyStampSize(side) + 'px; object-position:bottom; max-width:' + (partyImages(side).length > 1 ? '48%' : '100%')" />
                    </template>
                    <div :style="'flex:' + (100 - partyStampPos(side)) + ' 1 0'"></div>
                </div>
                <div class="mt-1 border-t border-current pt-1 text-[11px] opacity-60" x-show="isVisible(side + '_line')" x-text="document.custom.signature_label"></div>
                <div class="mt-1 border-t border-transparent pt-1 text-[11px]" x-show="!isVisible(side + '_line')">&nbsp;</div>
            </div>
        </template>
    </div>

    {{-- FOOTER --}}
    <div class="{{ $t['footer'] }}" x-show="isVisible('footer')">
        <p class="mx-auto max-w-xl text-center text-[11px]" x-text="document.custom.legal_footer"></p>
    </div>
</div>
