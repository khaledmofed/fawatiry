<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\User;
use App\Support\InvoiceLayoutDocument;
use App\Support\InvoicePreviewThemes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTitleAndBankDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvoice(): Invoice
    {
        return Invoice::query()->create([
            'invoice_number' => '1001',
            'status' => InvoiceStatus::Draft->value,
            'invoice_date' => now()->toDateString(),
            'currency' => 'GBP',
            'tax_total' => 0,
            'discount_total' => 0,
            'shipping_total' => 0,
            'subtotal' => 0,
            'total' => 0,
            'direction' => 'ltr',
        ]);
    }

    private function renderPdfHtml(Invoice $invoice): string
    {
        $invoice->load(['items', 'client', 'design', 'template']);
        $settings = CompanySetting::current();
        $document = InvoiceLayoutDocument::normalize($invoice->design?->document_json, $invoice);
        $theme = InvoicePreviewThemes::for('clean-white');

        return view('invoices.pdf.partials.frame-static', [
            'invoice' => $invoice,
            'document' => $document,
            'theme' => $theme,
            'themeSlug' => 'clean-white',
            'logoDataUri' => null,
            'company' => [
                'name' => $settings->company_name,
                'bank_accounts' => $settings->bank_accounts ?? [],
            ],
            'statusBadgeClasses' => '',
            'statusLabel' => 'Draft',
        ])->render();
    }

    public function test_invoice_number_can_be_changed_from_the_editor_and_must_be_unique(): void
    {
        $invoice = $this->makeInvoice();
        $other = Invoice::query()->create(array_merge($invoice->only([
            'status', 'invoice_date', 'currency', 'tax_total', 'discount_total', 'shipping_total', 'subtotal', 'total', 'direction',
        ]), ['invoice_number' => 'TAKEN-1']));
        $payload = [
            'status' => InvoiceStatus::Draft->value,
            'invoice_date' => now()->toDateString(),
            'currency' => 'GBP',
            'direction' => 'ltr',
        ];
        $this->actingAs(User::factory()->create());

        $this->patchJson(route('invoices.editor.meta', $invoice), $payload + ['invoice_number' => '  INV-2026/007 '])
            ->assertOk()
            ->assertJsonPath('invoice.number', 'INV-2026/007');
        $this->assertSame('INV-2026/007', $invoice->fresh()->invoice_number);
        $this->assertStringContainsString('INV-2026/007', $this->renderPdfHtml($invoice->fresh()));

        // Keeping its own number is fine; taking another invoice's number is not.
        $this->patchJson(route('invoices.editor.meta', $invoice), $payload + ['invoice_number' => 'INV-2026/007'])->assertOk();
        $this->patchJson(route('invoices.editor.meta', $invoice), $payload + ['invoice_number' => $other->invoice_number])
            ->assertStatus(422)->assertJsonValidationErrors('invoice_number');
        $this->patchJson(route('invoices.editor.meta', $invoice), $payload + ['invoice_number' => ''])
            ->assertStatus(422);
        $this->assertSame('INV-2026/007', $invoice->fresh()->invoice_number);
    }

    public function test_tax_rate_and_discount_from_editor_drive_the_totals(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs(User::factory()->create());

        $this->putJson(route('invoices.items.update', $invoice), ['items' => [
            ['name' => 'A', 'quantity' => 2, 'unit_price' => 100, 'tax_rate' => 5, 'discount' => 20],
            ['name' => 'B', 'quantity' => 1, 'unit_price' => 50, 'tax_rate' => 5, 'discount' => 0],
        ]])->assertOk()
            ->assertJsonPath('invoice.subtotal', 250)       // before discounts
            ->assertJsonPath('invoice.discount_total', 20)
            ->assertJsonPath('invoice.tax_total', 11.5)
            ->assertJsonPath('invoice.total', 241.5);       // 250 - 20 + 11.5

        // Invoice-level discount from the totals box, on top of line discounts.
        $this->patchJson(route('invoices.editor.meta', $invoice), [
            'status' => InvoiceStatus::Draft->value,
            'invoice_date' => now()->toDateString(),
            'currency' => 'GBP',
            'direction' => 'ltr',
            'shipping_total' => null,
            'extra_discount' => 41.5,
        ])->assertOk()
            ->assertJsonPath('invoice.extra_discount', 41.5)
            ->assertJsonPath('invoice.discount_total', 61.5)
            ->assertJsonPath('invoice.total', 200);

        // Percent: 10% of the subtotal after line discounts (230) = 23.
        $meta = [
            'status' => InvoiceStatus::Draft->value,
            'invoice_date' => now()->toDateString(),
            'currency' => 'GBP',
            'direction' => 'ltr',
        ];
        $this->patchJson(route('invoices.editor.meta', $invoice), $meta + ['extra_discount' => 10, 'extra_discount_type' => 'percent'])
            ->assertOk()
            ->assertJsonPath('invoice.extra_discount_type', 'percent')
            ->assertJsonPath('invoice.discount_total', 43)
            ->assertJsonPath('invoice.total', 218.5); // 230 + 11.5 - 23
        $this->assertStringContainsString('Discount (10%)', $this->renderPdfHtml($invoice->fresh()));
        $this->patchJson(route('invoices.editor.meta', $invoice), $meta + ['extra_discount' => 150, 'extra_discount_type' => 'percent'])
            ->assertStatus(422);

        $invoice->update(['extra_discount' => 0, 'extra_discount_type' => 'amount']);

        $this->putJson(route('invoices.items.update', $invoice), ['items' => [
            ['name' => 'A', 'quantity' => 2, 'unit_price' => 100, 'tax_rate' => 0, 'discount' => 0],
        ]])->assertOk()
            ->assertJsonPath('invoice.tax_total', 0)
            ->assertJsonPath('invoice.total', 200);

        // A save that raced a previous one carries ids that no longer exist — it must still apply.
        $this->putJson(route('invoices.items.update', $invoice), ['items' => [
            ['id' => 999999, 'name' => 'A', 'quantity' => 2, 'unit_price' => 100, 'tax_rate' => 10, 'discount' => ''],
        ]])->assertOk()
            ->assertJsonPath('invoice.tax_total', 20)
            ->assertJsonPath('invoice.total', 220);
    }

    public function test_party_stamp_size_is_saved_clamped_and_rendered(): void
    {
        $this->assertSame(112, InvoiceLayoutDocument::partyStampSize([], 'seller'));
        $this->assertSame(220, InvoiceLayoutDocument::partyStampSize(['seller_stamp_size' => 999], 'seller'));
        $this->assertSame(40, InvoiceLayoutDocument::partyStampSize(['buyer_stamp_size' => 5], 'buyer'));

        $invoice = $this->makeInvoice();
        $this->actingAs(User::factory()->create());
        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['seller_stamp_size'] = 180;
        $this->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])->assertOk();

        $this->assertStringContainsString('height:180px', $this->renderPdfHtml($invoice->fresh()));

        $this->assertSame(0, InvoiceLayoutDocument::partyStampPos([], 'buyer'));
        $this->assertSame(100, InvoiceLayoutDocument::partyStampPos(['buyer_stamp_x' => 140], 'buyer'));
        $doc['custom']['seller_stamp_x'] = 70;
        $this->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])->assertOk();
        $this->assertStringContainsString('flex:70 1 0', $this->renderPdfHtml($invoice->fresh()));
    }

    public function test_each_party_side_and_its_parts_can_be_hidden(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs(User::factory()->create());
        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['seller_label'] = 'SELLER-TITLE-X';
        $doc['custom']['buyer_label'] = 'BUYER-TITLE-X';
        $doc['custom']['signature_label'] = 'SIGN-LINE-X';

        $doc['custom']['visible'] = ['seller_title' => false];
        $this->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])->assertOk();
        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringNotContainsString('SELLER-TITLE-X', $html);
        $this->assertStringContainsString('BUYER-TITLE-X', $html);
        $this->assertSame(2, substr_count($html, 'SIGN-LINE-X'));

        $doc['custom']['visible'] = ['buyer' => false, 'seller_line' => false];
        $this->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])->assertOk();
        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringContainsString('SELLER-TITLE-X', $html);
        $this->assertStringNotContainsString('BUYER-TITLE-X', $html);
        $this->assertStringNotContainsString('SIGN-LINE-X', $html);
    }

    public function test_apostrophes_are_not_double_escaped_in_pdf(): void
    {
        $invoice = $this->makeInvoice();
        $client = \App\Models\Client::query()->create([
            'name' => "O'Brien", 'company' => 'A & B Ltd', 'address' => "1 Queen's Road Central, Hong Kong",
        ]);
        $invoice->update(['client_id' => $client->id]);

        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringNotContainsString('&amp;#039;', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('1 Queen&#039;s Road Central, Hong Kong', $html);
        $this->assertStringContainsString('A &amp; B Ltd', $html);
    }

    public function test_totals_rows_and_bill_to_fields_can_be_hidden(): void
    {
        $invoice = $this->makeInvoice();
        $client = \App\Models\Client::query()->create(['company' => 'OMEX TRADING CO', 'email' => 'hide-me@example.test']);
        $invoice->update(['client_id' => $client->id, 'subtotal' => 100, 'tax_total' => 0, 'total' => 100]);
        $this->actingAs(User::factory()->create());
        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['visible'] = ['total_tax' => false, 'total_subtotal' => false, 'bill_email' => false];
        $this->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])->assertOk();

        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertDoesNotMatchRegularExpression('/>\s*Tax\s*</', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*Subtotal\s*</', $html);
        $this->assertMatchesRegularExpression('/>\s*Total\s*</', $html);
        // Zero discount/shipping still show while their switch is on.
        $this->assertMatchesRegularExpression('/>\s*Discount\s*</', $html);
        $this->assertMatchesRegularExpression('/>\s*Shipping\s*</', $html);
        $this->assertStringContainsString('OMEX TRADING CO', $html);
        $this->assertStringNotContainsString('hide-me@example.test', $html);
    }

    public function test_client_name_is_optional_when_company_is_given(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('clients.store'), ['company' => 'OMEX TRADING CO'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clients', ['company' => 'OMEX TRADING CO', 'name' => null]);

        $this->post(route('clients.store'), ['email' => 'x@example.test'])->assertSessionHasErrors(['name', 'company']);
    }

    public function test_bank_accounts_are_saved_from_settings_and_empty_ones_dropped(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('settings.update'), [
                'company_name' => 'ABC Exports',
                'default_currency' => 'GBP',
                'bank_accounts' => [
                    ['label' => 'STERLING ACCOUNT - £GBP', 'bank' => 'Danske Bank', 'iban' => 'GB94DABA95079730000833', 'swift' => 'DABAGB2B'],
                    ['label' => '', 'bank' => '', 'iban' => ''],
                ],
            ])
            ->assertRedirect(route('settings.edit'));

        $accounts = CompanySetting::current()->bank_accounts;
        $this->assertCount(1, $accounts);
        $this->assertSame('DABAGB2B', $accounts[0]['swift']);

        $this->get(route('settings.edit'))->assertOk()->assertSee('DABAGB2B');
    }

    public function test_pdf_shows_custom_titles_and_bank_details(): void
    {
        CompanySetting::current()->update(['bank_accounts' => [
            ['label' => 'EURO ACCOUNT', 'bank' => 'Barclays Bank PLC', 'iban' => '445515490', 'swift' => 'CMFGUS33'],
        ]]);
        $invoice = $this->makeInvoice();
        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['eyebrow'] = 'Invoice';
        $doc['custom']['title'] = 'Proforma Invoice';

        $this->actingAs(User::factory()->create())
            ->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])
            ->assertOk();

        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringContainsString('Proforma Invoice', $html);
        $this->assertStringContainsString('Barclays Bank PLC', $html);
        $this->assertStringContainsString('CMFGUS33', $html);
        $this->assertStringNotContainsString('Sort Code', $html); // unused rows are hidden
    }

    public function test_bank_details_can_be_hidden_per_invoice(): void
    {
        CompanySetting::current()->update(['bank_accounts' => [['bank' => 'Barclays Bank PLC']]]);
        $invoice = $this->makeInvoice();
        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['show_bank'] = false;

        $this->actingAs(User::factory()->create())
            ->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])
            ->assertOk();

        $this->assertStringNotContainsString('Barclays Bank PLC', $this->renderPdfHtml($invoice->fresh()));
    }

    public function test_status_can_be_hidden_and_invoice_number_is_labelled(): void
    {
        $invoice = $this->makeInvoice();
        $this->assertStringContainsString('Draft', $this->renderPdfHtml($invoice));

        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['show_status'] = false;
        $this->actingAs(User::factory()->create())
            ->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])
            ->assertOk();

        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringNotContainsString('pdf-badge', $html);
        $this->assertStringContainsString('Invoice No.', $html);
        $this->assertSame('draft', $invoice->fresh()->status); // internal status untouched
    }

    public function test_seller_and_buyer_stamps_upload_and_render(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $invoice = $this->makeInvoice();
        $user = User::factory()->create();

        $res = $this->actingAs($user)->post(route('invoices.editor.party-stamp', $invoice), [
            'side' => 'buyer',
            'image' => \Illuminate\Http\UploadedFile::fake()->image('buyer.png', 80, 80),
        ])->assertOk()->json();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($res['path']);

        $custom = $invoice->fresh()->design->document_json['custom'];
        $this->assertSame($res['path'], $custom['buyer_stamp']);

        $html = view('invoices.pdf.partials.frame-static', [
            'invoice' => $invoice->fresh()->load(['items', 'client']),
            'document' => InvoiceLayoutDocument::normalize($invoice->fresh()->design->document_json, $invoice),
            'theme' => InvoicePreviewThemes::for('clean-white'),
            'themeSlug' => 'clean-white',
            'logoDataUri' => null,
            'company' => ['name' => 'ABC Exports'],
            'partyImages' => ['buyer_stamp' => 'data:image/png;base64,BUYER'],
            'statusBadgeClasses' => '',
            'statusLabel' => 'Draft',
        ])->render();
        $this->assertStringContainsString('The Seller', $html);
        $this->assertStringContainsString('The Buyer', $html);
        $this->assertStringContainsString('data:image/png;base64,BUYER', $html);

        // Removing (no file) clears it and deletes the file.
        $this->actingAs($user)->post(route('invoices.editor.party-stamp', $invoice), ['side' => 'buyer'])->assertOk();
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($res['path']);
        $this->assertNull($invoice->fresh()->design->document_json['custom']['buyer_stamp']);
    }

    public function test_any_section_can_be_hidden(): void
    {
        $invoice = $this->makeInvoice();
        $invoice->update(['notes' => 'NOTE-TEXT-123']);
        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringContainsString('NOTE-TEXT-123', $html);
        $this->assertStringContainsString('Invoice No.', $html);
        $this->assertStringContainsString('The Seller', $html);

        $doc = InvoiceLayoutDocument::normalize(null, $invoice);
        $doc['custom']['visible'] = ['notes' => false, 'number' => false, 'items' => false, 'footer' => false];
        $doc['custom']['show_parties'] = false;
        $this->actingAs(User::factory()->create())
            ->patchJson(route('invoices.design.update', $invoice), ['document' => $doc])
            ->assertOk();

        $html = $this->renderPdfHtml($invoice->fresh());
        $this->assertStringNotContainsString('NOTE-TEXT-123', $html);
        $this->assertStringNotContainsString('Invoice No.', $html);
        $this->assertStringNotContainsString('No line items', $html);
        $this->assertStringNotContainsString('The Seller', $html);
        $this->assertStringContainsString('Sign here', $html); // signature line returns when Seller/Buyer is hidden
    }

    public function test_editor_page_renders(): void
    {
        CompanySetting::current()->update(['bank_accounts' => [['bank' => 'Barclays Bank PLC']]]);
        $invoice = $this->makeInvoice();

        $this->actingAs(User::factory()->create())
            ->get(route('invoices.editor', $invoice))
            ->assertOk()
            ->assertSee('Proforma Invoice')
            ->assertSee('Barclays Bank PLC');
    }
}
