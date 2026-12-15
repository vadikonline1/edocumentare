<?php

namespace Tests\Unit\Dosar;

use App\Services\Dosar\PdfOrderParser;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PdfOrderParserTest extends TestCase
{
    #[Test]
    public function it_extracts_order_number_in_p_format(): void
    {
        $text = "ORDINUL NR. 0123/P\nemis la 05.07.2024";

        $this->assertSame('123/P', PdfOrderParser::extractNrOrdin($text));
    }

    #[Test]
    public function it_returns_null_when_no_order_number_is_present(): void
    {
        $this->assertNull(PdfOrderParser::extractNrOrdin('text fără număr de ordin'));
        $this->assertNull(PdfOrderParser::extractNrOrdin(null));
    }

    #[Test]
    public function it_extracts_the_first_valid_date_from_text(): void
    {
        $this->assertSame('05.07.2024', PdfOrderParser::extractOrdinDate('din 05.07.2024, pag. 2'));
    }

    #[Test]
    public function it_rejects_impossible_dates(): void
    {
        $this->assertNull(PdfOrderParser::extractOrdinDate('data 31.02.2024'));
    }

    #[Test]
    public function it_reads_date_from_filename_with_separators(): void
    {
        $this->assertSame('05.07.2024', PdfOrderParser::extractDateFromFilename('ordin-05-07-2024.pdf'));
        $this->assertSame('05.07.2024', PdfOrderParser::extractDateFromFilename('ordin_din_5_7_2024.pdf'));
    }

    #[Test]
    public function it_converts_dmy_to_database_date(): void
    {
        $this->assertSame('2024-07-05', PdfOrderParser::toDbDate('05.07.2024'));
        $this->assertNull(PdfOrderParser::toDbDate('31.02.2024'));
        $this->assertNull(PdfOrderParser::toDbDate(null));
    }

    #[Test]
    public function it_extracts_entries_with_minor_children_count(): void
    {
        $text = "1. (16689/2022). Copii minori: 2\n2. (16690/2022).";

        $entries = PdfOrderParser::extractEntries($text);

        $this->assertCount(2, $entries);
        $this->assertSame('16689/2022', $entries[0]['cod']);
        $this->assertSame(2, $entries[0]['copii_minori']);
        $this->assertSame('16690/2022', $entries[1]['cod']);
        $this->assertSame(0, $entries[1]['copii_minori']);
        $this->assertSame(1, $entries[0]['line_num']);
    }

    #[Test]
    public function it_normalizes_spaced_rd_codes(): void
    {
        $entries = PdfOrderParser::extractEntries('1. ( 52316 / RD / 2024)');

        $this->assertCount(1, $entries);
        $this->assertSame('52316/RD/2024', $entries[0]['cod']);
    }

    #[Test]
    public function it_extracts_cod_rd_unic_format(): void
    {
        $entries = PdfOrderParser::extractEntries('cod RD: 123/2022');

        $this->assertCount(1, $entries);
        $this->assertSame('cod_rd_unic', $entries[0]['tip']);
        $this->assertSame('123/2022', $entries[0]['cod']);
    }

    #[Test]
    public function it_deduplicates_entries_by_code_keeping_the_first(): void
    {
        $text = "1. (16689/2022)\n5. (16689/2022)";

        $this->assertCount(1, PdfOrderParser::extractEntries($text));
    }

    #[Test]
    public function parse_combines_order_date_and_entries(): void
    {
        $text = "ORDINUL NR. 45/P din 10.03.2025\n1. (16689/2022). Copii minori: 0";

        $parsed = PdfOrderParser::parse($text, 'ordin.pdf');

        $this->assertSame('45/P', $parsed['nr_ordin']);
        $this->assertSame('10.03.2025', $parsed['ordin_date']);
        $this->assertCount(1, $parsed['entries']);
    }
}
