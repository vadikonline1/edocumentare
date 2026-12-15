<?php

namespace Tests\Unit\Mail;

use App\Services\Mail\AliasNamer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AliasNamerTest extends TestCase
{
    #[Test]
    public function it_builds_first_and_last_name_address(): void
    {
        $this->assertSame('vadim.purici@edocumentare.md', AliasNamer::addressFor('Vadim Purici'));
    }

    #[Test]
    public function it_transliterates_romanian_diacritics(): void
    {
        $this->assertSame('ioana.turcanu', AliasNamer::localPartFor('Ioana Țurcanu'));
        $this->assertSame('stefan.ababei', AliasNamer::localPartFor('Ștefan Ababei'));
        $this->assertSame('ana.ilie', AliasNamer::localPartFor('Ană Ilie'));
    }

    #[Test]
    public function it_uses_first_and_last_word_for_multi_part_names(): void
    {
        $this->assertSame('ion.vasile', AliasNamer::localPartFor('  Ion  Ion Vasile  '));
    }

    #[Test]
    public function it_keeps_hyphens_and_drops_apostrophes(): void
    {
        $this->assertSame('ana-maria.popescu', AliasNamer::localPartFor('Ana-Maria Popescu'));
        $this->assertSame('dannunzio', AliasNamer::localPartFor("D'Annunzio"));
    }

    #[Test]
    public function it_uses_single_word_names_as_is(): void
    {
        $this->assertSame('vadim', AliasNamer::localPartFor('Vadim'));
        $this->assertSame('jose', AliasNamer::localPartFor('José'));
    }

    #[Test]
    public function it_rejects_empty_or_unusable_names(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AliasNamer::localPartFor('   ');
    }

    #[Test]
    public function it_rejects_names_without_latin_letters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AliasNamer::localPartFor('Иван Петров');
    }
}
