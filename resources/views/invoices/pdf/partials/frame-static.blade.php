@php
    /** @var array<string, string> $t */
    $t = $theme;
    $heroDark = in_array($themeSlug ?? '', ['corporate-blue', 'creative-agency', 'luxury-black-gold', 'dark-modern', 'premium-gold'], true);
    $pdfColors = \App\Support\InvoicePreviewThemes::pdfColors($themeSlug ?? 'clean-white');
    $custom = is_array($document['custom'] ?? null) ? $document['custom'] : [];
    $rtl = $invoice->direction === 'rtl';
    $cellLabel = $rtl ? 'right' : 'left';
    $cellValue = $rtl ? 'left' : 'right';
    $outerEnd = $rtl ? 'left' : 'right';
    // Show/hide any section — mirrors isVisible() in invoice-editor-alpine.js.
    $show = function (string $key) use ($custom): bool {
        $flag = ['status' => 'show_status', 'bank' => 'show_bank', 'parties' => 'show_parties'][$key] ?? null;
        if ($flag) {
            return ($custom[$flag] ?? true) !== false;
        }
        $visible = is_array($custom['visible'] ?? null) ? $custom['visible'] : [];

        return ($visible[$key] ?? true) !== false;
    };
    $showParties = $show('parties');

    // Logo scale: replicate the editor's logoImageStyle() using dimension scaling (DomPDF has no transform support)
    $logoScale = min(2.0, max(0.3, (float)($document['logo']['scale'] ?? 1)));
    $logoMaxPx = (int) round(88 * $logoScale);
    $logoOffsetX = max(-24, min(24, (float)($document['logo']['offset_x'] ?? 0)));
    $logoOffsetY = max(-24, min(24, (float)($document['logo']['offset_y'] ?? 0)));
    $logoPadL  = $logoOffsetX > 0 ? (int)$logoOffsetX : 0;
    $logoPadR  = $logoOffsetX < 0 ? (int)abs($logoOffsetX) : 0;
    $logoPadT  = $logoOffsetY > 0 ? (int)$logoOffsetY : 0;
    $logoPadB  = $logoOffsetY < 0 ? (int)abs($logoOffsetY) : 0;
@endphp

{{-- DomPDF: avoid responsive-only Tailwind (lg:/sm:) and fragile flex; use tables + explicit alignment. --}}
<div class="{{ $t['wrap'] }}" dir="{{ $invoice->direction }}" style="{{ $pdfColors['wrapStyle'] }}; padding:14px 26px 10px;">

    {{-- ═══════════════════════════════════════ TOP BAR ═══════════════════════════════════════ --}}
    @php $hasHeroBar = !empty($pdfColors['topBarStyle']); @endphp
    <div class="{{ $t['topBar'] }}" @if($hasHeroBar) style="{{ $pdfColors['topBarStyle'] }}" @endif>
        <table width="100%" style="border-collapse:collapse;">
            <tr>
                @if(!empty($logoDataUri) && $show('logo'))
                <td style="width:{{ $logoMaxPx + 20 }}px; vertical-align:top; padding:{{ $logoPadT }}px {{ $logoPadR + 12 }}px {{ $logoPadB }}px {{ $logoPadL }}px; overflow:visible;">
                        <img
                            src="{{ $logoDataUri }}"
                            alt=""
                            style="display:block; max-width:{{ $logoMaxPx }}px; max-height:{{ $logoMaxPx }}px; width:auto; height:auto; object-fit:contain;"
                        />
                </td>
                @endif
                <td style="vertical-align:top; padding:4px 8px 4px 0;">
                    @if($show('eyebrow'))
                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider" style="{{ $hasHeroBar ? 'opacity:0.7; color:inherit;' : '' }} {{ $heroDark && !$hasHeroBar ? '' : '' }}">{!! \App\Support\InvoicePdfAssets::pdfPlain(($custom['eyebrow'] ?? '') ?: __('Invoice')) !!}</p>
                    @endif
                    @if($show('title'))
                    <h1 class="{{ $t['title'] }}" @if($hasHeroBar) style="color:inherit;" @endif>{!! \App\Support\InvoicePdfAssets::pdfPlain(($custom['title'] ?? '') ?: __('Invoice')) !!}</h1>
                    @endif
                </td>
                <td style="vertical-align:top; text-align:{{ $outerEnd }}; white-space:nowrap; padding:4px 0 4px 8px; {{ $hasHeroBar ? 'color:inherit;' : '' }}">
                    @if($show('number'))
                    <p class="text-sm"><span style="opacity:0.7;">{{ __('Invoice No.') }}:</span> <span class="font-mono font-bold" style="font-size:1rem;">{{ $invoice->invoice_number }}</span></p>
                    @endif
                    @if($show('status'))
                        <div style="margin-top:8px;">
                            <span class="pdf-badge {{ $statusBadgeClasses }}" @if($hasHeroBar) style="border-color:rgba(255,255,255,0.5); color:#ffffff;" @endif>{{ $statusLabel }}</span>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══════════════════════ TWO COLUMNS — matches editor layout exactly ════════════════════ --}}
    {{-- LEFT : From (company) + Invoice details                                                  --}}
    {{-- RIGHT: Bill to (client)                                                                  --}}
    <table width="100%" style="border-collapse:collapse; margin-top:16px;">
        <tr>
            {{-- LEFT COLUMN --}}
            <td style="width:50%; vertical-align:top; padding:0 14px 0 0;">
                {{-- From --}}
                @if($show('from'))
                <div style="margin-bottom:12px;">
                    <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('From') }}</p>
                    <div class="min-w-0 space-y-1 text-sm">
                        <p class="text-base font-bold leading-snug">{!! \App\Support\InvoicePdfAssets::pdfPlain($company['name'] ?? '') ?: '—' !!}</p>
                        <p class="whitespace-pre-line opacity-90">{!! \App\Support\InvoicePdfAssets::pdfPlain($company['address'] ?? '') ?: '—' !!}</p>
                        @if(!empty($company['phone']))
                            <p class="opacity-90">{!! \App\Support\InvoicePdfAssets::pdfPlain($company['phone']) !!}</p>
                        @endif
                        @if(!empty($company['email']))
                            <p class="opacity-90">{!! \App\Support\InvoicePdfAssets::pdfPlain($company['email']) !!}</p>
                        @endif
                        @if(!empty($company['vat_number']))
                            <p class="text-xs opacity-75">{{ __('VAT') }}: {!! \App\Support\InvoicePdfAssets::pdfPlain($company['vat_number']) !!}</p>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Invoice details — same position as in the editor (left column, below From) --}}
                @if($show('details'))
                <div>
                    <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Invoice details') }}</p>
                    <table width="100%" style="border-collapse:collapse; font-size:0.75rem;">
                        <tr>
                            <td style="padding:5px 0; border-bottom:1px solid rgba(0,0,0,0.08); vertical-align:middle; opacity:0.75; width:25%;">{{ __('Issue date') }}</td>
                            <td style="padding:5px 0; border-bottom:1px solid rgba(0,0,0,0.08); vertical-align:middle; font-weight:500; width:25%;">{{ $invoice->invoice_date?->format('Y-m-d') ?? '—' }}</td>
                            <td style="padding:5px 0 5px 12px; border-bottom:1px solid rgba(0,0,0,0.08); vertical-align:middle; opacity:0.75; width:25%;">{{ __('Due date') }}</td>
                            <td style="padding:5px 0; border-bottom:1px solid rgba(0,0,0,0.08); vertical-align:middle; font-weight:500; width:25%;">{{ $invoice->due_date?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    </table>
                </div>
                @endif
            </td>

            {{-- RIGHT COLUMN — Bill to (client card) --}}
            <td style="width:50%; vertical-align:top; padding:0 0 0 14px;">
                @if($show('bill_to'))
                <div class="pdf-client-card {{ $t['clientCard'] }}" style="{{ $pdfColors['cardStyle'] }}; border-radius:10px; padding:14px;">
                <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Bill to') }}</p>
                @if($invoice->client)
                    <div class="space-y-2 text-sm">
                        @if($invoice->client->name && $show('bill_name'))
                            <p class="font-semibold">{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->name) !!}</p>
                        @endif
                        @if($invoice->client->company && $show('bill_company'))
                            <p @if(!$invoice->client->name || !$show('bill_name')) class="font-semibold" @endif>{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->company) !!}</p>
                        @endif
                        @if($invoice->client->address && $show('bill_address'))
                            <p class="whitespace-pre-line">{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->address) !!}</p>
                        @endif
                        @if($invoice->client->email && $show('bill_email'))
                            <p>{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->email) !!}</p>
                        @endif
                        @if($invoice->client->phone && $show('bill_phone'))
                            <p>{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->phone) !!}</p>
                        @endif
                        @if(!empty($invoice->client->vat_number) && $show('bill_vat'))
                            <p class="text-xs opacity-75">{{ __('VAT') }}: {!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->client->vat_number) !!}</p>
                        @endif
                    </div>
                @else
                    <p class="text-sm" style="opacity:0.7;">{{ __('No client assigned') }}</p>
                @endif
                </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- ═══════════════════════════════════ LINE ITEMS TABLE ══════════════════════════════════ --}}
    @if($show('items'))
    @php
        $unit = trim((string) ($custom['unit'] ?? ''));
        $cur = $invoice->currency;
        $qtyFmt = fn ($q) => rtrim(rtrim(number_format((float) $q, 3, '.', ''), '0'), '.');
        $gridBorder = 'border:1px solid rgba(0,0,0,0.45);';
        $thCell = $pdfColors['thStyle'].'; '.$gridBorder.' text-align:center; vertical-align:middle; padding:6px 8px; font-weight:600; font-size:0.78rem; line-height:1.3;';
        $tdCell = $pdfColors['tdStyle'].'; '.$gridBorder.' text-align:center; vertical-align:middle; padding:7px 8px; font-variant-numeric:tabular-nums;';
        $itemsSum = $invoice->items->sum(fn ($i) => (float) $i->line_total);
    @endphp
    <div style="margin-top:16px;">
        <table width="100%" style="border-collapse:collapse; table-layout:fixed;">
            <thead>
                <tr>
                    <th class="pdf-th-cell {{ $t['th'] }}" style="{{ $thCell }} width:9%;">{{ __('Item') }}<br>{{ __('NO.') }}</th>
                    <th class="pdf-th-cell {{ $t['th'] }}" style="{{ $thCell }} width:37%;">{{ __('Description') }}</th>
                    <th class="pdf-th-cell {{ $t['th'] }}" style="{{ $thCell }} width:17%;">{{ __('Unit price') }}<br>({{ $cur }}@if($unit !== '')/{{ $unit }}@endif)</th>
                    <th class="pdf-th-cell {{ $t['th'] }}" style="{{ $thCell }} width:14%;">{{ __('QTY.') }}@if($unit !== '')<br>({{ $unit }})@endif</th>
                    <th class="pdf-th-cell {{ $t['th'] }}" style="{{ $thCell }} width:23%;">{{ __('Amount') }}<br>({{ $cur }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->items as $item)
                    <tr style="page-break-inside:avoid;">
                        <td class="pdf-td-cell {{ $t['td'] }}" style="{{ $tdCell }}">{{ $loop->iteration }}</td>
                        <td class="pdf-td-cell {{ $t['td'] }}" style="{{ $tdCell }}">
                            <span style="font-weight:500;">{!! \App\Support\InvoicePdfAssets::pdfPlain($item->name) !!}</span>
                            @if(!empty($item->description))
                                <div style="font-size:0.72rem; opacity:0.6; margin-top:2px; line-height:1.35;">{!! \App\Support\InvoicePdfAssets::pdfPlain($item->description) !!}</div>
                            @endif
                        </td>
                        <td class="pdf-td-cell {{ $t['td'] }}" style="{{ $tdCell }}">{{ e(number_format((float) $item->unit_price, 2, '.', '')) }}</td>
                        <td class="pdf-td-cell {{ $t['td'] }}" style="{{ $tdCell }}">{{ e($qtyFmt($item->quantity)) }}</td>
                        <td class="pdf-td-cell {{ $t['td'] }}" style="{{ $tdCell }} font-weight:600;">{{ e(number_format((float) $item->line_total, 2, '.', '')) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="pdf-td-cell {{ $t['td'] }}" colspan="5" style="{{ $tdCell }} opacity:0.5;">{{ __('No line items') }}</td>
                    </tr>
                @endforelse
                @if($invoice->items->isNotEmpty())
                    <tr style="page-break-inside:avoid;">
                        <td class="pdf-td-cell {{ $t['td'] }}" colspan="5" style="{{ $tdCell }} font-weight:700; letter-spacing:0.02em;">{{ __('TOTAL AMOUNT') }}: {{ $cur }} {{ e(number_format($itemsSum, 2, '.', '')) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @endif

    {{-- ════════════════════════════════════════ TOTALS ════════════════════════════════════════ --}}
    @if($show('totals'))
    {{-- Two-column table pushes the totals box to the end (right for LTR, left for RTL).       --}}
    {{-- Avoids text-align:right + inline-block, which DomPDF misrenders with w-full classes.   --}}
    <table width="100%" style="border-collapse:collapse; margin-top:14px; page-break-inside:avoid;">
        <tr>
            @if(!$rtl)<td style="vertical-align:top;"></td>@endif
            <td style="width:300px; vertical-align:top;">
                <div style="{{ $pdfColors['totalsStyle'] }}; border-radius:10px; padding:12px; box-sizing:border-box;">
                    <table width="100%" style="border-collapse:collapse; font-size:0.875rem;">
                        @if($show('total_subtotal'))
                        <tr>
                            <td style="padding:5px 0; width:55%; opacity:0.7; text-align:{{ $cellLabel }}; vertical-align:middle;">{{ __('Subtotal') }}</td>
                            <td style="padding:5px 0; width:45%; text-align:{{ $cellValue }}; vertical-align:middle; font-variant-numeric:tabular-nums; font-weight:600;">{{ e(number_format((float) $invoice->subtotal, 2, '.', '')) }}</td>
                        </tr>
                        @endif
                        @if($show('total_tax'))
                        <tr>
                            <td style="padding:5px 0; opacity:0.7; text-align:{{ $cellLabel }}; vertical-align:middle;">{{ __('Tax') }}</td>
                            <td style="padding:5px 0; text-align:{{ $cellValue }}; vertical-align:middle; font-variant-numeric:tabular-nums; font-weight:600;">{{ e(number_format((float) $invoice->tax_total, 2, '.', '')) }}</td>
                        </tr>
                        @endif
                        @if($show('total_discount'))
                        <tr>
                            <td style="padding:5px 0; opacity:0.7; text-align:{{ $cellLabel }}; vertical-align:middle;">{{ __('Discount') }}@if($invoice->extra_discount_type === 'percent' && (float) $invoice->extra_discount > 0) ({{ rtrim(rtrim(number_format((float) $invoice->extra_discount, 2, '.', ''), '0'), '.') }}%)@endif</td>
                            <td style="padding:5px 0; text-align:{{ $cellValue }}; vertical-align:middle; font-variant-numeric:tabular-nums; font-weight:600;">{{ e(number_format((float) $invoice->discount_total, 2, '.', '')) }}</td>
                        </tr>
                        @endif
                        @if($show('total_shipping'))
                        <tr>
                            <td style="padding:5px 0; opacity:0.7; text-align:{{ $cellLabel }}; vertical-align:middle;">{{ __('Shipping') }}</td>
                            <td style="padding:5px 0; text-align:{{ $cellValue }}; vertical-align:middle; font-variant-numeric:tabular-nums; font-weight:600;">{{ e(number_format((float) $invoice->shipping_total, 2, '.', '')) }}</td>
                        </tr>
                        @endif
                        @if($show('total_grand'))
                        <tr>
                            <td colspan="2" style="padding:0;"><div style="{{ $pdfColors['grandStyle'] }}; margin:4px 0; border-bottom:none; border-left:none; border-right:none;"></div></td>
                        </tr>
                        <tr>
                            <td style="{{ $pdfColors['grandStyle'] }}; border:none; padding:6px 0 2px; text-align:{{ $cellLabel }}; font-weight:700; font-size:1rem; vertical-align:middle;">{{ __('Total') }}</td>
                            <td style="{{ $pdfColors['grandStyle'] }}; border:none; padding:6px 0 2px; text-align:{{ $cellValue }}; font-weight:700; font-size:1rem; vertical-align:middle; font-variant-numeric:tabular-nums;">{{ $invoice->currency }} {{ e(number_format((float) $invoice->total, 2, '.', '')) }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </td>
            @if($rtl)<td style="vertical-align:top;"></td>@endif
        </tr>
    </table>
    @endif

    {{-- ══════════════════════════════════ NOTES & TERMS ══════════════════════════════════════ --}}
    @if($invoice->notes && $show('notes'))
        <div class="{{ $t['notes'] }}" style="margin-top:12px;">
            <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Notes') }}</p>
            <div class="whitespace-pre-line text-sm">{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->notes) !!}</div>
        </div>
    @endif

    @if($invoice->terms && $show('terms'))
        <div style="margin-top:12px;">
            <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Terms') }}</p>
            <div class="whitespace-pre-line text-sm" style="padding:4px 0;">{!! \App\Support\InvoicePdfAssets::pdfPlain($invoice->terms) !!}</div>
        </div>
    @endif

    {{-- ═════════════════════════════════════ BANK DETAILS ═════════════════════════════════════ --}}
    @php
        $bankAccounts = \App\Support\BankDetails::clean($company['bank_accounts'] ?? []);
        $bankRows = \App\Support\BankDetails::usedFields($bankAccounts);
        $bankHasTitles = collect($bankAccounts)->contains(fn ($a) => $a['label'] !== '');
    @endphp
    @if($show('bank') && count($bankAccounts) > 0)
        <div style="margin-top:12px; page-break-inside:avoid;">
            <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Bank details for payment') }}</p>
            @if(count($bankAccounts) === 1)
                {{-- One account: two label/value pairs per row to save height --}}
                @php $only = $bankAccounts[0]; @endphp
                <table width="100%" style="border-collapse:collapse; font-size:0.72rem; border:1px solid rgba(0,0,0,0.12); table-layout:fixed;">
                    @if($only['label'] !== '')
                        <tr style="border-bottom:1px solid rgba(0,0,0,0.12);">
                            <td colspan="4" style="padding:5px 10px; text-align:{{ $cellLabel }}; font-weight:700;">{!! \App\Support\InvoicePdfAssets::pdfPlain($only['label']) !!}</td>
                        </tr>
                    @endif
                    @foreach(array_chunk($bankRows, 2, true) as $pair)
                        <tr style="border-bottom:1px solid rgba(0,0,0,0.06);">
                            @foreach($pair as $key => $label)
                                <td style="width:18%; padding:3px 6px 3px 10px; text-align:{{ $cellLabel }}; white-space:nowrap; opacity:0.7; font-weight:500;">{{ $label }}</td>
                                <td style="width:32%; padding:3px 10px 3px 4px; text-align:{{ $cellLabel }}; font-weight:600; overflow-wrap:anywhere;">{!! \App\Support\InvoicePdfAssets::pdfPlain($only[$key]) !!}</td>
                            @endforeach
                            @if(count($pair) === 1)
                                <td style="width:18%;"></td><td style="width:32%;"></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            @else
            <table width="100%" style="border-collapse:collapse; font-size:0.72rem; border:1px solid rgba(0,0,0,0.12);">
                @if($bankHasTitles)
                    <tr style="border-bottom:1px solid rgba(0,0,0,0.12);">
                        <td style="padding:5px 10px;"></td>
                        @foreach($bankAccounts as $account)
                            <td style="padding:5px 10px; text-align:{{ $cellLabel }}; font-weight:700;">{!! \App\Support\InvoicePdfAssets::pdfPlain($account['label']) !!}</td>
                        @endforeach
                    </tr>
                @endif
                @foreach($bankRows as $key => $label)
                    <tr style="border-bottom:1px solid rgba(0,0,0,0.06);">
                        <td style="padding:3px 10px; text-align:{{ $cellLabel }}; white-space:nowrap; opacity:0.7; font-weight:500; width:1%;">{{ $label }}</td>
                        @foreach($bankAccounts as $account)
                            <td style="padding:3px 10px; text-align:{{ $cellLabel }}; font-weight:600;">{!! \App\Support\InvoicePdfAssets::pdfPlain($account[$key]) !!}</td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
            @endif
        </div>
    @endif

    {{-- ════════════════════════════════ SIGNATURE & THANK YOU ════════════════════════════════ --}}
    @php $showSignature = !$showParties && $show('signature'); @endphp
    @if($show('thank_you') || $showSignature)
    <table width="100%" style="border-collapse:collapse; margin-top:16px; border-top:1px solid rgba(0,0,0,0.12); page-break-inside:avoid;">
        <tr>
            <td style="width:50%; vertical-align:top; padding:12px 14px 6px 0;">
                @if($show('thank_you'))
                <p class="{{ $t['sectionTitle'] }} mb-2">{{ __('Thank you') }}</p>
                <p class="text-sm whitespace-pre-line" style="margin:0; padding:4px 0 0; line-height:1.5;">{!! \App\Support\InvoicePdfAssets::pdfPlain($custom['thank_you'] ?? '') !!}</p>
                @endif
            </td>
            @if(!$showSignature)
                <td style="width:50%;"></td>
            @else
            <td style="width:50%; vertical-align:top; padding:12px 0 6px 14px; text-align:{{ $outerEnd }};">
                <p class="{{ $t['sectionTitle'] }} mb-2" style="text-align:{{ $outerEnd }};">{{ __('Signature') }}</p>
                <p class="text-sm" style="text-align:{{ $outerEnd }}; margin:0 0 8px;">{!! \App\Support\InvoicePdfAssets::pdfPlain($custom['signature_label'] ?? '') !!}</p>
                @if($rtl)
                    <div class="{{ $t['sigLine'] }}" style="max-width:220px; margin-right:0; margin-left:auto;">{{ __('Sign here') }}</div>
                @else
                    <div class="{{ $t['sigLine'] }}" style="max-width:220px; margin-left:auto; margin-right:0;">{{ __('Sign here') }}</div>
                @endif
            </td>
            @endif
        </tr>
    </table>
    @endif

    {{-- ═══════════════════════════════════ SELLER / BUYER ═══════════════════════════════════ --}}
    @if($showParties)
        @php
            $pi = $partyImages ?? [];
            $sides = [
                'seller' => [
                    'name' => $company['name'] ?? '',
                    'images' => !empty($pi['seller_stamp'])
                        ? [$pi['seller_stamp']]
                        : array_values(array_filter([$pi['company_stamp'] ?? null, $pi['company_signature'] ?? null])),
                ],
                'buyer' => [
                    'name' => $invoice->client ? ($invoice->client->company ?: $invoice->client->name) : '',
                    'images' => array_values(array_filter([$pi['buyer_stamp'] ?? null])),
                ],
            ];
        @endphp
        @php
            $boxH = max(\App\Support\InvoiceLayoutDocument::partyStampSize($custom, 'seller'), \App\Support\InvoiceLayoutDocument::partyStampSize($custom, 'buyer'));
            $sideTd = fn ($first) => 'width:50%; padding:0; '.($first ? 'padding-inline-end' : 'padding-inline-start').':20px;';
        @endphp
        {{-- Two rows (head: title + name, foot: stamp + line) so both signature lines stay level. --}}
        <table width="100%" style="border-collapse:collapse; margin-top:18px; page-break-inside:avoid;">
            <tr>
                @foreach($sides as $side => $party)
                    <td style="{{ $sideTd($loop->first) }} vertical-align:top;">
                        @if($show($side))
                            @if($show($side.'_title'))
                                <p class="{{ $t['sectionTitle'] }}" style="margin:0 0 4px;">{!! \App\Support\InvoicePdfAssets::pdfPlain($custom[$side.'_label'] ?? '') !!}</p>
                            @endif
                            @if($show($side.'_name'))
                                <p class="text-sm" style="margin:0; font-weight:600;">{!! \App\Support\InvoicePdfAssets::pdfPlain($party['name']) !!}</p>
                            @endif
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                @foreach($sides as $side => $party)
                    <td style="{{ $sideTd($loop->first) }} vertical-align:bottom;">
                        @if($show($side))
                            @php
                                $sz = \App\Support\InvoiceLayoutDocument::partyStampSize($custom, $side);
                                $pos = \App\Support\InvoiceLayoutDocument::partyStampPos($custom, $side);
                                $imgs = $show($side.'_stamp') ? $party['images'] : [];
                            @endphp
                            <div style="height:{{ $boxH }}px; margin-top:6px; display:flex; align-items:flex-end; gap:6px; overflow:hidden;">
                                <div style="flex:{{ $pos }} 1 0;"></div>
                                @foreach($imgs as $src)
                                    <img src="{{ $src }}" alt="" style="flex-shrink:0; height:{{ $sz }}px; width:auto; max-width:{{ count($imgs) > 1 ? '48%' : '100%' }}; object-fit:contain; object-position:bottom;" />
                                @endforeach
                                <div style="flex:{{ 100 - $pos }} 1 0;"></div>
                            </div>
                            @if($show($side.'_line'))
                                <div style="border-top:1px solid currentColor; opacity:0.6; padding-top:3px; font-size:11px;">{!! \App\Support\InvoicePdfAssets::pdfPlain($custom['signature_label'] ?? '') !!}</div>
                            @else
                                <div style="border-top:1px solid transparent; padding-top:3px; font-size:11px;">&nbsp;</div>
                            @endif
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    {{-- ══════════════════════════════════════ FOOTER ══════════════════════════════════════════ --}}
    @if($show('footer'))
    <div class="{{ $t['footer'] }}" style="margin-top:10px;">
        <p class="mx-auto w-full max-w-xl text-center text-[11px] whitespace-pre-line">{!! \App\Support\InvoicePdfAssets::pdfPlain($custom['legal_footer'] ?? '') !!}</p>
    </div>
    @endif
</div>
