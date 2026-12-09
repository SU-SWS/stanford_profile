<?php

use Codeception\Attribute as CodeceptionAttribute;
use Drupal\config_pages\Entity\ConfigPages;

require_once __DIR__ . '/../TestFilesTrait.php';

/**
 * Test for the local lockup settings.
 */
#[CodeceptionAttribute\Group('local-footer')]
#[CodeceptionAttribute\Group('local-footer-lockup')]
// phpcs:ignore DrupalPractice.General.ClassName.ClassPrefix
class LocalFooterLockupCest {

  use TestFilesTrait;

  /**
   * Setup work before running tests.
   *
   * @param AcceptanceTester $I
   *   The working class.
   */
  // phpcs:ignore Drupal.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
  public function _before(AcceptanceTester $I) {
    $this->prepareImage();
  }

  /**
   * Always cleanup the config after testing.
   *
   * @param \AcceptanceTester $I
   *   Tester.
   */
  // phpcs:ignore Drupal.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
  public function _after(AcceptanceTester $I) {
    if ($config_page = ConfigPages::load('stanford_local_footer')) {
      $config_page->delete();
    }
    $this->removeFiles();
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsA(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'a');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Last line full width option');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsB(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'b');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Secondary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsD(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'd');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee('Site title line');
    $I->canSee(__FUNCTION__ . ' Tertiary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsE(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'e');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Secondary title line');
    $I->canSee(__FUNCTION__ . ' Tertiary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsH(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'h');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Organization name');
    $I->canSee(__FUNCTION__ . ' Tertiary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsI(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'i');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Organization name');
    $I->canSee(__FUNCTION__ . ' Tertiary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsM(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'm');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Secondary title line');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsO(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'o');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Organization name');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsP(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'p');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Organization name');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsR(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'r');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Last line full width option');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsS(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 's');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Secondary title line');
    $I->canSee(__FUNCTION__ . ' Organization name');
  }

  /**
   * Test the lockup settings overrides.
   */
  public function testLockupSettingsT(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 't');
    $I->checkOption('Use the logo supplied by the theme');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');
    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->canSee(__FUNCTION__ . ' Site title line');
    $I->canSee(__FUNCTION__ . ' Secondary title line');
    $I->canSee(__FUNCTION__ . ' Tertiary title line');
    $I->canSee(__FUNCTION__ . ' Organization name');
  }

  /**
   * Test the logo image settings overrides.
   */
  public function testLogoWithLockup(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'a');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');

    // Add custom logo.
    $I->uncheckOption('Use the logo supplied by the theme');

    // In case there was an image already.
    if ($I->grabMultiple('input[value="Remove"]')) {
      $I->click('Remove');
    }

    $I->attachFile('input[name="files[su_local_foot_loc_img_0]"]', $this->logoPath);
    $I->click('Upload');

    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $I->seeElement('.su-lockup__custom-logo');
    $I->assertNotEmpty($I->grabAttributeFrom('.su-lockup__custom-logo', 'alt'));
    $I->canSee(__FUNCTION__ . ' Site title line');
  }

  /**
   * Test for the logo without the lockup text.
   */
  public function testLogoWithOutLockup(AcceptanceTester $I) {
    $I->logInWithRole('administrator');
    $I->amOnPage('/admin/config/system/local-footer');
    $I->canSeeResponseCodeIs(200);
    $I->checkOption('Enabled');
    $I->uncheckOption('Use Default Lockup');
    $I->selectOption('Lockup Options', 'none');
    $I->fillField('Line 1', __FUNCTION__ . ' Site title line');
    $I->fillField('Line 2', __FUNCTION__ . ' Secondary title line');
    $I->fillField('Line 3', __FUNCTION__ . ' Tertiary title line');
    $I->fillField('Line 4', __FUNCTION__ . ' Organization name');
    $I->fillField('Line 5', __FUNCTION__ . ' Last line full width option');

    // Add custom logo.
    $I->uncheckOption('Use the logo supplied by the theme');

    // In case there was an image already.
    if ($I->grabMultiple('input[value="Remove"]')) {
      $I->click('Remove');
    }

    // For CircleCI.
    $I->attachFile('input[name="files[su_local_foot_loc_img_0]"]', $this->logoPath);
    $I->click('Upload');

    $I->click('Save');
    $I->see('Local Footer has been', '.messages-list');

    $I->amOnPage('/');
    $img_alt = $I->grabAttributeFrom('.su-local-footer .su-lockup__custom-logo', 'alt');
    $I->assertNotEmpty($img_alt);
    $I->assertEquals(__FUNCTION__ . ' Site title line', $img_alt);
  }

}
