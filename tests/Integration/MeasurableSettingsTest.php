<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\MicrosoftTeams\tests;

use Piwik\Tests\Framework\TestCase\IntegrationTestCase;
use Piwik\Plugins\MicrosoftTeams\MeasurableSettings;
use Piwik\Tests\Framework\Fixture;

/**
 * @group MicrosoftTeams
 * @group MeasurableSettingsTest
 * @group Plugins
 */
class MeasurableSettingsTest extends IntegrationTestCase
{
    private $settings;
    private $idSite;

    public function setUp(): void
    {
        parent::setUp();

        Fixture::loadAllTranslations();
        Fixture::createSuperUser();
        $this->idSite = Fixture::createWebsite('2014-01-01 00:01:02');

        $this->settings = new MeasurableSettings($this->idSite);
    }

    public function testMicrosoftTeamsSiteSettingsDefaultValue()
    {
        $this->assertEmpty($this->settings->clientID->getValue());
        $this->assertEmpty($this->settings->clientSecret->getValue());
        $this->assertEmpty($this->settings->clientSecretExpiryDate->getValue());
        $this->assertEmpty($this->settings->teamID->getValue());
        $this->assertEmpty($this->settings->tenantID->getValue());
    }

    public function testMicrosoftTeamsSiteSettingsChangeSuccess()
    {
        $this->settings->clientID->setValue('siteClientID');
        $this->settings->clientSecret->setValue('siteClientSecret');
        $this->settings->tenantID->setValue('siteTenantID');
        $this->settings->teamID->setValue('siteTeamID');

        $this->assertEquals('siteClientID', $this->settings->clientID->getValue());
        $this->assertEquals('siteClientSecret', $this->settings->clientSecret->getValue());
        $this->assertEquals('siteTenantID', $this->settings->tenantID->getValue());
        $this->assertEquals('siteTeamID', $this->settings->teamID->getValue());
        $this->assertEmpty($this->settings->clientSecretExpiryDate->getValue());
    }

    public function testMicrosoftTeamsSiteSettingsIsRequiredFieldsSetFalseWhenEmpty()
    {
        $this->assertFalse($this->settings->isRequiredFieldsSet());
    }

    public function testMicrosoftTeamsSiteSettingsIsRequiredFieldsSetTrueWhenAllSet()
    {
        $this->settings->clientID->setValue('siteClientID');
        $this->settings->clientSecret->setValue('siteClientSecret');
        $this->settings->tenantID->setValue('siteTenantID');
        $this->settings->teamID->setValue('siteTeamID');

        $this->assertTrue($this->settings->isRequiredFieldsSet());
    }

    public function testMicrosoftTeamsSiteSettingsGetRequiredFieldsWithValue()
    {
        $this->settings->clientID->setValue('siteClientID');
        $this->settings->clientSecret->setValue('siteClientSecret');
        $this->settings->tenantID->setValue('siteTenantID');
        $this->settings->teamID->setValue('siteTeamID');

        $fields = $this->settings->getRequiredFieldsWithValue();

        $this->assertEquals([
            'clientID' => 'siteClientID',
            'clientSecret' => 'siteClientSecret',
            'tenantID' => 'siteTenantID',
            'teamID' => 'siteTeamID',
        ], $fields);
    }

    public function testMicrosoftTeamsSiteSettingsGetClientSecretExpiryDate()
    {
        $this->assertEquals('', $this->settings->getClientSecretExpiryDate());

        $this->settings->clientSecretExpiryDate->setValue('2025-12-31');
        $this->assertEquals('2025-12-31', $this->settings->getClientSecretExpiryDate());
    }

    public function testMicrosoftTeamsSiteSettingsClientSecretExpiryDateException()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid date format, allowed date format is YYYY-MM-DD');
        $this->settings->clientSecretExpiryDate->setValue('invalid-date');
    }

    public function testMicrosoftTeamsSiteSettingsAreSiteSpecific()
    {
        // Create a second site
        $idSite2 = Fixture::createWebsite('2014-02-01 00:01:02');

        // Set settings for site 1
        $this->settings->clientID->setValue('site1ClientID');
        $this->settings->clientSecret->setValue('site1ClientSecret');
        $this->settings->tenantID->setValue('site1TenantID');
        $this->settings->teamID->setValue('site1TeamID');
        $this->settings->save();

        // Create settings for site 2
        $settings2 = new MeasurableSettings($idSite2);
        $settings2->clientID->setValue('site2ClientID');
        $settings2->clientSecret->setValue('site2ClientSecret');
        $settings2->tenantID->setValue('site2TenantID');
        $settings2->teamID->setValue('site2TeamID');
        $settings2->save();

        // Verify they are independent
        $reloadedSettings1 = new MeasurableSettings($this->idSite);
        $reloadedSettings2 = new MeasurableSettings($idSite2);

        $this->assertEquals('site1ClientID', $reloadedSettings1->clientID->getValue());
        $this->assertEquals('site2ClientID', $reloadedSettings2->clientID->getValue());
    }
}
