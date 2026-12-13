<?php

declare(strict_types=1);

namespace Tests\Unit\Terminal;

use ChernegaSergiy\TerminalUi\Terminal\Ansi;
use ChernegaSergiy\TerminalUi\Terminal\Layout;
use PHPUnit\Framework\TestCase;

final class LayoutTest extends TestCase
{
    protected function setUp() : void
    {
        Ansi::setEnabled(false);
    }

    protected function tearDown() : void
    {
        Ansi::setEnabled(null);
    }

    public function testSpacesReturnsRequestedCount() : void
    {
        $this->assertSame('   ', Layout::spaces(3));
    }

    public function testSpacesIsEmptyForZeroAndNegativeCounts() : void
    {
        $this->assertSame('', Layout::spaces(0));
        $this->assertSame('', Layout::spaces(-4));
    }

    public function testPaddingFillsUpToWidth() : void
    {
        $this->assertSame('   ', Layout::padding('ab', 5));
    }

    public function testPaddingCountsWideCharactersAsTwoCells() : void
    {
        $this->assertSame('   ', Layout::padding('日本', 7));
    }

    public function testPaddingIsEmptyWhenTextIsWiderThanWidth() : void
    {
        $this->assertSame('', Layout::padding('abcdef', 3));
    }

    public function testRuleWithoutLabelFillsWholeWidth() : void
    {
        $this->assertSame('┌─────┐', Layout::rule('┌', '┐', 5));
    }

    public function testRuleCentresLabel() : void
    {
        $this->assertSame('└───↓───┘', Layout::rule('└', '┘', 7, '↓'));
    }

    public function testRuleSplitsOddRemainderToTheRight() : void
    {
        $this->assertSame('┌─ab──┐', Layout::rule('┌', '┐', 5, 'ab'));
    }

    public function testRuleCutsLabelThatDoesNotFit() : void
    {
        $this->assertSame('┌abc┐', Layout::rule('┌', '┐', 3, 'abcdef'));
    }

    public function testRuleStylesOnlyTheLabel() : void
    {
        Ansi::setEnabled(true);

        $this->assertSame("┌─\033[90mab\033[0m──┐", Layout::rule('┌', '┐', 5, 'ab', Ansi::GRAY));
    }
}
