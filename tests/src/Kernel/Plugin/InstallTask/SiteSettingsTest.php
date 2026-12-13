<?php

namespace Drupal\Tests\stanford_profile\Kernel\Plugin\InstallTask;

use Drupal\config_pages\Entity\ConfigPagesType;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Stream;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Drupal\stanford_profile\Plugin\InstallTask\SiteSettings;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the site settings install task.
 */
#[Group('stanford_profile')]
#[RunTestsInSeparateProcesses]
class SiteSettingsTest extends KernelTestBase {

  /**
   * {@inheritDoc}
   */
  protected static $modules = [
    'system',
    'config_pages',
    'config_pages_overrides',
    'externalauth',
    'path_alias',
    'user',
    'field',
    'node',
  ];

  /**
   * The response guzzle mock object will return.
   *
   * @var \GuzzleHttp\Psr7\Stream
   */
  protected $guzzleResponse;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->setInstallProfile('stanford_profile');

    $this->installEntitySchema('user');
    $this->installEntitySchema('user_role');
    $this->installEntitySchema('field_storage_config');
    $this->installEntitySchema('field_config');
    $this->installEntitySchema('config_pages_type');
    $this->installEntitySchema('config_pages');
    $this->installEntitySchema('node');
    $this->installSchema('externalauth', 'authmap');
    $this->installConfig('system');

    Role::create(['label' => 'Owner', 'id' => "site_manager"])->save();

    $config_page_type = ConfigPagesType::create([
      'id' => 'stanford_basic_site_settings',
      'menu' => ['path' => '/foo'],
      'context' => [],
    ]);
    $config_page_type->setThirdPartySetting('config_pages_overrides', $this->randomMachineName(), [
      'field' => 'su_site_name',
      'delta' => '0',
      'column' => 'value',
      'config_name' => 'system.site',
      'config_item' => 'name',
    ]);
    $config_page_type->setThirdPartySetting('config_pages_overrides', $this->randomMachineName(), [
      'field' => 'su_site_email',
      'delta' => '0',
      'column' => 'value',
      'config_name' => 'system.site',
      'config_item' => 'mail',
    ]);

    $config_page_type->save();

    $field_storage = FieldStorageConfig::create([
      'field_name' => 'su_site_email',
      'entity_type' => 'config_pages',
      'type' => 'email',
    ]);
    $field_storage->save();
    FieldConfig::create([
      'entity_type' => 'config_pages',
      'field_storage' => $field_storage,
      'bundle' => 'stanford_basic_site_settings',
      'label' => 'Email',
    ])->save();

    $field_storage = FieldStorageConfig::create([
      'field_name' => 'su_site_name',
      'entity_type' => 'config_pages',
      'type' => 'string',
    ]);
    $field_storage->save();
    FieldConfig::create([
      'entity_type' => 'config_pages',
      'field_storage' => $field_storage,
      'bundle' => 'stanford_basic_site_settings',
      'label' => 'Name',
    ])->save();

    $field_storage = FieldStorageConfig::create([
      'field_name' => 'su_hide_ext_link_icons',
      'entity_type' => 'config_pages',
      'type' => 'boolean',
    ]);
    $field_storage->save();
    FieldConfig::create([
      'entity_type' => 'config_pages',
      'field_storage' => $field_storage,
      'bundle' => 'stanford_basic_site_settings',
      'label' => 'Hide Ext Links',
    ])->save();

    $field_storage = FieldStorageConfig::create([
      'field_name' => 'su_site_created',
      'entity_type' => 'config_pages',
      'type' => 'timestamp',
    ]);
    $field_storage->save();
    FieldConfig::create([
      'entity_type' => 'config_pages',
      'field_storage' => $field_storage,
      'bundle' => 'stanford_basic_site_settings',
      'label' => 'Created',
    ])->save();

    drupal_flush_all_caches();

    // Fetch from SNOW even though this isn't an ACSF environment.
    $this->setSetting('stanford_profile_snow_test', TRUE);
    $this->container->set('logger.channel.stanford_profile', $this->createMock(LoggerChannelInterface::class));

    $data = json_encode([
      'result' => [
        [
          [
            'webSiteTitle' => 'foo bar',
            'webSiteAddress' => 'default',
            'sunetId' => 'barfoo',
            'fullName' => 'Bar Foo',
            'email' => 'barfoo@stanford.edu',
            'webSiteOwners' => [
              [
                'sunetId' => 'barfoo',
                'fullName' => 'Bar Foo',
                'email' => 'barfoo@stanford.edu',
              ],
              [
                'sunetId' => 'bazbar',
                'fullName' => 'Baz Bar',
                'email' => 'bazbar@stanford.edu',
              ],
            ],
          ],
        ],
      ],
    ]);

    $resource = fopen('php://memory', 'r+');
    fwrite($resource, $data);
    rewind($resource);
    $this->guzzleResponse = new Stream($resource);
  }

  /**
   * Add the service with appropriate mock properties.
   *
   * @param string|null $throw_guzzle_exception
   *   Class name for guzzle to throw.
   *
   * @throws \Exception
   */
  protected function runInstallTask($throw_guzzle_exception = NULL) {
    $this->container->set('http_client', $this->getMockGuzzle($throw_guzzle_exception));
    $this->container->set('logger.channel.stanford_profile', $this->createMock(LoggerChannelInterface::class));
    $plugin = SiteSettings::create($this->container, [], '', []);
    $install_state['forms']['install_configure_form']['site_name'] = 'foo bar';
    $plugin->runTask($install_state);
  }

  /**
   * Get the mock guzzle client service.
   *
   * @param string|null $throw_guzzle_exception
   *   The class of the exception to throw.
   *
   * @return \PHPUnit\Framework\MockObject\MockObject
   *   The mocked service.
   */
  protected function getMockGuzzle($throw_guzzle_exception = NULL) {
    $client = $this->createMock(ClientInterface::class);
    $response = $this->createMock(ResponseInterface::class);
    $request = $this->createMock(RequestInterface::class);

    switch ($throw_guzzle_exception) {
      case GuzzleException::class:
        $response->method('getBody')
          ->willThrowException(new ClientException('Failed here', $request, $response));
        break;

      case \Exception::class:
        $response->method('getBody')
          ->willThrowException(new \Exception('Failed here'));
        break;

      default:
        $response->method('getBody')
          ->willReturnReference($this->guzzleResponse);
        break;
    }

    $client->method('send')
      ->willReturn($this->getTokenResponse(['access_token' => 'foo-token', 'token_type' => 'Bearer']));
    $client->method('request')->willReturn($response);
    return $client;
  }

  /**
   * Get a token endpoint response.
   *
   * @param array $data
   *   Response data.
   *
   * @return \GuzzleHttp\Psr7\Response
   *   Response object.
   */
  protected function getTokenResponse(array $data) {
    return new Response(200, ['Content-Type' => 'application/json'], json_encode($data));
  }

  /**
   * When the service gets a correct API response, the config will change.
   */
  public function testValidInstallTasks() {
    $this->assertNotEquals('foo bar', \Drupal::config('system.site')
      ->get('name'));

    $this->runInstallTask();

    drupal_flush_all_caches();
    $this->assertEquals('foo bar', \Drupal::config('system.site')->get('name'));
    $this->assertEquals('barfoo@stanford.edu', \Drupal::config('system.site')
      ->get('mail'));

    $users = \Drupal::entityTypeManager()
      ->getStorage('user')
      ->loadByProperties(['name' => ['barfoo', 'bazbar']]);
    $this->assertCount(2, $users);
    $this->assertEquals('https://foo bar.sites.stanford.edu', \Drupal::state()
      ->get('xmlsitemap_base_url'));

    // Site owners are mapped to the provider samlauth uses to find accounts.
    $authmap = \Drupal::service('externalauth.authmap');
    foreach ($users as $user) {
      $this->assertEquals($user->id(), $authmap->getUid($user->getAccountName(), 'samlauth'));
    }
  }

  /**
   * When the API returns no results, no changes will be made.
   */
  public function testEmptyApiResult() {
    $resource = fopen('php://memory', 'r+');
    fwrite($resource, json_encode(['result' => []]));
    rewind($resource);
    $this->guzzleResponse = new Stream($resource);

    $this->runInstallTask();

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
    $this->assertEmpty(\Drupal::entityTypeManager()
      ->getStorage('user')
      ->loadByProperties(['name' => 'barfoo']));
  }

  /**
   * When the API can't find the site, no changes will be made.
   */
  public function testSiteNotFound() {
    $data = json_encode(['result' => [['message' => 'no records found']]]);
    $resource = fopen('php://memory', 'r+');
    fwrite($resource, $data);
    rewind($resource);
    $this->guzzleResponse = new Stream($resource);

    $this->runInstallTask();

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
    $this->assertEmpty(\Drupal::config('system.site')->get('mail'));
  }

  /**
   * When the API doesn't return a json object, no changes will be made.
   */
  public function testIncorrectApiResponse() {
    $resource = fopen('php://memory', 'r+');
    fwrite($resource, $this->randomString());
    rewind($resource);
    $this->guzzleResponse = new Stream($resource);

    $this->runInstallTask();

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
    $this->assertEmpty(\Drupal::config('system.site')->get('mail'));
  }

  /**
   * By default the API request uses HTTP basic auth.
   */
  public function testBasicAuth() {
    $this->setSetting('stanford_profile_snow_api_user', 'foo-user');
    $this->setSetting('stanford_profile_snow_api_pass', 'foo-pass');

    $response = $this->createMock(ResponseInterface::class);
    $response->method('getBody')->willReturnReference($this->guzzleResponse);

    $requests = [];
    $client = $this->createMock(ClientInterface::class);
    $client->expects($this->never())->method('send');
    $client->method('request')
      ->willReturnCallback(function ($method, $uri, $options) use (&$requests, $response) {
        $requests[] = [$method, $uri, $options];
        return $response;
      });
    $this->container->set('http_client', $client);

    $plugin = SiteSettings::create($this->container, [], '', []);
    $install_state['forms']['install_configure_form']['site_name'] = 'foo bar';
    $plugin->runTask($install_state);

    $this->assertCount(1, $requests);
    $this->assertEquals('GET', $requests[0][0]);
    $this->assertEquals(['foo-user', 'foo-pass'], $requests[0][2]['auth']);
    $this->assertArrayNotHasKey('Authorization', $requests[0][2]['headers']);

    drupal_flush_all_caches();
    $this->assertEquals('foo bar', \Drupal::config('system.site')->get('name'));
  }

  /**
   * The API request uses the OAuth2 token as a bearer token.
   */
  public function testBearerToken() {
    $this->setSetting('stanford_profile_snow_auth', SiteSettings::AUTH_OAUTH);
    $response = $this->createMock(ResponseInterface::class);
    $response->method('getBody')->willReturnReference($this->guzzleResponse);

    $token_requests = [];
    $requests = [];
    $client = $this->createMock(ClientInterface::class);
    $client->method('send')
      ->willReturnCallback(function (RequestInterface $request) use (&$token_requests) {
        $token_requests[] = $request;
        return $this->getTokenResponse(['access_token' => 'foo-token']);
      });
    $client->method('request')
      ->willReturnCallback(function ($method, $uri, $options) use (&$requests, $response) {
        $requests[] = [$method, $uri, $options];
        return $response;
      });
    $this->container->set('http_client', $client);

    $plugin = SiteSettings::create($this->container, [], '', []);
    $install_state['forms']['install_configure_form']['site_name'] = 'foo bar';
    $plugin->runTask($install_state);

    $this->assertCount(1, $token_requests);
    $this->assertEquals('POST', $token_requests[0]->getMethod());
    $this->assertEquals(SiteSettings::SNOW_TOKEN_URL, (string) $token_requests[0]->getUri());
    parse_str((string) $token_requests[0]->getBody(), $token_params);
    $this->assertEquals('client_credentials', $token_params['grant_type']);

    $this->assertCount(1, $requests);
    $this->assertEquals('GET', $requests[0][0]);
    $this->assertEquals('Bearer foo-token', $requests[0][2]['headers']['Authorization']);
    $this->assertArrayNotHasKey('auth', $requests[0][2]);
  }

  /**
   * If the token endpoint returns an error, no changes will be made.
   */
  public function testMissingToken() {
    $this->setSetting('stanford_profile_snow_auth', SiteSettings::AUTH_OAUTH);
    $client = $this->createMock(ClientInterface::class);
    $client->method('send')
      ->willReturn($this->getTokenResponse(['error' => 'access_denied']));
    $client->expects($this->never())->method('request');
    $this->container->set('http_client', $client);

    $plugin = SiteSettings::create($this->container, [], '', []);
    $install_state['forms']['install_configure_form']['site_name'] = 'foo bar';
    $plugin->runTask($install_state);

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
  }

  /**
   * If exceptions are thrown, the service should be able to handle it.
   */
  public function testExceptions() {
    $this->runInstallTask(\Exception::class);

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
    $this->assertEmpty(\Drupal::config('system.site')->get('mail'));

    $this->runInstallTask(GuzzleException::class);

    drupal_flush_all_caches();
    $this->assertEmpty(\Drupal::config('system.site')->get('name'));
    $this->assertEmpty(\Drupal::config('system.site')->get('mail'));
  }

}
