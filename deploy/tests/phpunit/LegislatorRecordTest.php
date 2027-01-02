<?php

use PHPUnit\Framework\TestCase;

/**
 * Legislator::record(), which has everything that the API publishes about a legislator.
 */
class LegislatorRecordTest extends TestCase
{
    protected function setUp(): void
    {
        $database = new Database();
        if ($database->connect_mysqli() === false) {
            $this->markTestSkipped('No database.');
        }
    }

    public function testARecordHasTheLegislatorsBills(): void
    {
        $legislator = Legislator::record('aqaskew');

        $this->assertSame(457, (int) $legislator['id']);
        $this->assertSame('aqaskew', $legislator['shortname']);
        $this->assertSame('house', $legislator['chamber']);

        // The most recent is first.
        $bill = $legislator['bills'][0];
        $this->assertSame('hb171', $bill['number']);
        $this->assertSame('2026', $bill['year']);
        $this->assertSame('https://www.richmondsunlight.com/bill/2026/hb171/', $bill['url']);
    }

    /**
     * William Mims left office in 2006, and the fixtures have no bills from before 2024.
     */
    public function testALegislatorWithNoBillsHasNoListOfThem(): void
    {
        $legislator = Legislator::record('wcmims');

        $this->assertSame('2006', $legislator['year_ended']);
        $this->assertArrayNotHasKey('bills', $legislator);
    }

    public function testALegislatorWhoDoesntExistHasNoRecord(): void
    {
        foreach (['nobody-at-all', 'AQASKEW', "aqaskew' OR 1=1", "aqaskew\n", 'ab', ''] as $shortname) {
            $this->assertNull(Legislator::record($shortname), $shortname);
        }
    }

    /**
     * The API publishes a legislator's record, so other people's programs rely on its fields: don't
     * remove or rename one, or change its type, without meaning to change the API. A new field
     * needn't be listed for this test to pass, but should be.
     */
    public function testARecordKeepsTheFieldsThatTheApiPublishes(): void
    {
        // Every legislator has these, though those with a "?" may be null.
        $always = [
            'id' => 'string', 'name' => 'string', 'shortname' => 'string', 'name_formatted' => 'string',
            'chamber' => 'string', 'district' => '?string', 'district_id' => '?string',
            'district_description' => '?string', 'district_boundaries' => '?string',
            'partisanship' => '?string', 'date_started' => '?string', 'date_ended' => '?string',
            'year_started' => '?string', 'year_ended' => '?string', 'party' => 'string',
            'bio' => '?string', 'bluesky' => '?string', 'rss_url' => '?string', 'age' => '?string',
            'address_district' => 'string', 'address_richmond' => '?string', 'phone_district' => '?string',
            'phone_richmond' => '?string', 'race' => '?string', 'sex' => '?string', 'email' => '?string',
            'website' => '?string', 'place' => '?string', 'lis_id' => '?string', 'sbe_id' => '?string',
            'suffix' => 'string', 'prefix' => 'string', 'pronoun' => 'string', 'possessive' => 'string',
            'party_name' => 'string', 'website_name' => 'string', 'website_archived' => '?int',
            'activity' => 'array',
        ];
        foreach (['aqaskew', 'rcdeeds', 'wcmims'] as $shortname) {
            $legislator = Legislator::record($shortname);
            foreach ($always as $field => $type) {
                $this->assertArrayHasKey($field, $legislator, $shortname);
                if ($type[0] === '?' && $legislator[$field] === null) {
                    continue;
                }
                $this->assertSame(ltrim($type, '?'), get_debug_type($legislator[$field]), $shortname . ' ' . $field);
            }
        }

        $legislator = Legislator::record('aqaskew');
        $this->assertSame(['shortname', 'name', 'position'], array_keys($legislator['committees'][0]));
        $this->assertSame(
            ['id', 'number', 'catch_line', 'date_introduced', 'name', 'year', 'status', 'url'],
            array_keys($legislator['bills'][0])
        );
        $this->assertIsInt($legislator['bills'][0]['id']);
    }
}
