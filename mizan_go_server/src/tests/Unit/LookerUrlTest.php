<?php

namespace Tests\Unit;

use App\Dashboard\LookerUrl;
use PHPUnit\Framework\TestCase;

/** Ported from LookerUrlTest (mizan-server). */
class LookerUrlTest extends TestCase
{
    private const BASE = 'https://datastudio.google.com/embed/reporting/fa17ff4f/page/rYuAG';

    public function test_same_as_javascript_build_url(): void
    {
        // buildUrl("area_1") from the test page (BASE_URL, FILTER_ID df25, OPERATOR IN, value "AREA 1")
        $url = LookerUrl::build(self::BASE, ['df25' => LookerUrl::filterValue('AREA 1')]);

        $this->assertSame(
            self::BASE.'?params=%7B%22df25%22%3A%22include%25EE%2580%25800%25EE%2580%2580IN%25EE%2580%2580AREA%25201%22%7D',
            $url,
        );
    }

    public function test_several_values_in_one_filter_are_separated_like_the_other_parts(): void
    {
        $this->assertSame("include\u{E000}0\u{E000}IN\u{E000}Bogor\u{E000}Jakarta Pusat", LookerUrl::filterValue('Bogor', 'Jakarta Pusat'));
    }

    public function test_several_filters_in_one_params_and_no_filters_keeps_url(): void
    {
        $this->assertSame(self::BASE, LookerUrl::build(self::BASE, []));

        $url = LookerUrl::build(self::BASE.'?hl=id', [
            'df1' => LookerUrl::filterValue('A'),
            'df2' => LookerUrl::filterValue('B'),
        ]);
        $this->assertStringStartsWith(self::BASE.'?hl=id&params=%7B%22df1%22%3A%22include', $url);
        $this->assertStringContainsString('%2C%22df2%22%3A%22include', $url);
    }

    public function test_encode_uri_component_keeps_characters_javascript_keeps(): void
    {
        $this->assertSame("a-b_c.d!~*'()%20%2F%3F%26", LookerUrl::encodeUriComponent("a-b_c.d!~*'() /?&"));
    }

    public function test_split_items_trims_and_removes_empty_and_duplicates(): void
    {
        $this->assertSame(['AREA 1', 'Area 1', 'AREA 2'], LookerUrl::splitItems(" AREA 1 \n\nArea 1\r\nAREA 1\nAREA 2"));
    }

    public function test_case_variants_add_upper_lower_and_title_case_once(): void
    {
        $this->assertSame(
            ['KCU Jakarta MMS', 'KCU JAKARTA MMS', 'kcu jakarta mms', 'Kcu Jakarta Mms', 'AREA 1', 'area 1', 'Area 1'],
            LookerUrl::caseVariants(' KCU Jakarta MMS ', 'AREA 1'),
        );
    }
}
