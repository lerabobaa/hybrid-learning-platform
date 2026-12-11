<?php

namespace Tests\Feature\MathAi;

use App\Support\MathAi\MathMarkdown;
use Tests\TestCase;

class MathMarkdownTest extends TestCase
{
    public function test_formulas_survive_markdown(): void
    {
        $html = (string) MathMarkdown::render("**Формула:** \$a_1 + a_2 = \\frac{1}{2}\$ і \$\\{x\\}\$\n\n\$\$\\sin^2 x + \\cos^2 x = 1\$\$");

        $this->assertStringContainsString('<strong>Формула:</strong>', $html);
        $this->assertStringContainsString('$a_1 + a_2 = \\frac{1}{2}$', $html);
        $this->assertStringContainsString('$\\{x\\}$', $html);
        $this->assertStringContainsString('$$\\sin^2 x + \\cos^2 x = 1$$', $html);
    }

    public function test_formulas_with_pipes_work_inside_tables(): void
    {
        $html = (string) MathMarkdown::render("| Рівняння | Умова |\n|---|---|\n| \$\\sin x = a\$ | \$|a| \\le 1\$ |");

        $this->assertStringContainsString('<table>', $html);
        $this->assertStringContainsString('<td>$|a| \\le 1$</td>', $html);
    }

    public function test_html_is_escaped(): void
    {
        $html = (string) MathMarkdown::render('<script>alert(1)</script> $<b>x</b>$ [link](javascript:alert(1))');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
    }
}
