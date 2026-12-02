<?php

namespace Drupal\stanford_profile\Plugin\InstallTask;

use Acquia\DrupalEnvironmentDetector\AcquiaDrupalEnvironmentDetector;
use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Password\PasswordGeneratorInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\externalauth\AuthmapInterface;
use Drupal\stanford_profile\Attribute\InstallTask;
use Drupal\stanford_profile\InstallTaskBase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use League\OAuth2\Client\Provider\GenericProvider;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * SNOW site settings installation.
 */
#[InstallTask(id: 'stanford_profile_site_settings')]
class SiteSettings extends InstallTaskBase implements ContainerFactoryPluginInterface {

  /**
   * The fallback site name.
   */
  const DEFAULT_SITE = 'default';

  /**
   * Service now api endpoint.
   */
  const SNOW_API = 'https://stanforddev.service-now.com/api/stu/su_acsf_site_requester_information/requestor';

  /**
   * Service now OAuth2 token endpoint.
   */
  const SNOW_TOKEN_URL = 'https://stanforddev.service-now.com/oauth_token.do';

  /**
   * Authenticate to the SNOW API with HTTP basic auth.
   */
  const AUTH_BASIC = 'basic';

  /**
   * Authenticate to the SNOW API with an OAuth2 bearer token.
   */
  const AUTH_OAUTH = 'oauth';

  /**
   * Guzzle service.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $client;

  /**
   * Authmap service.
   *
   * @var \Drupal\externalauth\AuthmapInterface
   */
  protected $authmap;

  /**
   * Password generator service.
   *
   * @var \Drupal\Core\Password\PasswordGeneratorInterface
   */
  protected $passwordGenerator;

  /**
   * State Service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * Logger channel service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * {@inheritDoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('http_client'),
      $container->get('externalauth.authmap'),
      $container->get('password_generator'),
      $container->get('state'),
      $container->get('logger.channel.stanford_profile')
    );
  }

  /**
   * {@inheritDoc}
   */
  final public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entityTypeManager, ClientInterface $client, AuthmapInterface $authmap, PasswordGeneratorInterface $password_generator, StateInterface $state, LoggerChannelInterface $logger) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entityTypeManager;
    $this->client = $client;
    $this->authmap = $authmap;
    $this->passwordGenerator = $password_generator;
    $this->state = $state;
    $this->logger = $logger;
  }

  /**
   * {@inheritDoc}
   */
  public function runTask(array &$install_state): void {
    $this->state->set('nobots', TRUE);
    $this->state->set('stanford-created', time());

    $node_pages = [
      '403_page' => '4b8018dc-49a6-4018-9c54-e8c3e462beee',
      '404_page' => '6d51339d-ff67-498d-98e9-d8228d36fd51',
      'front_page' => '72f0069b-f1ec-4122-af73-6aa841faea90',
    ];

    // @codeCoverageIgnoreStart
    foreach ($node_pages as $page => $uuid) {
      if ($node = $this->getNode($uuid)) {
        $this->state->set("stanford_profile.$page", '/node/' . $node->id());
      }
    }

    $fetch_from_snow = Settings::get('stanford_profile_snow_test', FALSE) || AcquiaDrupalEnvironmentDetector::isAcsfEnv();
    if (!$fetch_from_snow) {
      return;
    }
    // @codeCoverageIgnoreEnd
    $site_name = $install_state['forms']['install_configure_form']['site_name'] ?? self::DEFAULT_SITE;
    $site_name = Html::escape($site_name);

    $site_data = $this->getSnowData($site_name);
    if (empty($site_data)) {
      return;
    }
    $this->state->set('xmlsitemap_base_url', "https://$site_name.sites.stanford.edu");

    $config_page = $this->entityTypeManager->getStorage('config_pages')
      ->load('stanford_basic_site_settings');
    if (!$config_page) {
      $config_page = $this->entityTypeManager->getStorage('config_pages')
        ->create([
          'type' => 'stanford_basic_site_settings',
          'context' => 'a:0:{}',
        ]);
    }
    $config_page->set('su_hide_ext_link_icons', TRUE);
    $config_page->set('su_site_created', time());
    $config_page->set('su_site_email', $site_data['email']);
    $config_page->set('su_site_name', $site_data['webSiteTitle']);
    $config_page->save();

    $this->addSiteOwner($site_data['sunetId'], $site_data['email']);

    if (isset($site_data['webSiteOwners'])) {
      foreach ($site_data['webSiteOwners'] as $owner) {
        if ($owner['sunetId'] == $site_data['sunetId']) {
          continue;
        }

        $this->addSiteOwner($owner['sunetId'], $owner['email']);
      }
    }
  }

  /**
   * Add a user with the site manager role.
   *
   * @param string $sunet
   *   User SunetId.
   * @param string $email
   *   User email.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function addSiteOwner($sunet, $email) {
    /** @var \Drupal\user\UserInterface $new_user */
    $new_user = $this->entityTypeManager->getStorage('user')->create([
      'name' => $sunet,
      'pass' => $this->passwordGenerator->generate(),
      'mail' => $email,
      'roles' => ['site_manager'],
      'status' => 1,
    ]);
    $new_user->save();
    $this->authmap->save($new_user, 'samlauth', $sunet);
  }

  /**
   * Get site information from the SNOW API.
   *
   * @param string $site_name
   *   The requested name of the site.
   *
   * @return array|null
   *   Returned data if any exist.
   */
  protected function getSnowData($site_name): ?array {
    $api_url = Settings::get('stanford_profile_snow_api_url', self::SNOW_API);
    try {
      $options = [
        'query' => ['website_address' => $site_name],
        'headers' => ['Accept' => 'application/json'],
      ];
      $response = $this->client->request('GET', $api_url, $this->addSnowAuth($options));

      $response = json_decode((string) $response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);

      // If the response body was not a json string.
      if (!is_array($response)) {
        throw new \Exception('Could not decode JSON from SNOW API.');
      }

      if (isset($response['result'][0]['message']) && preg_match('/no records found/i', $response['result'][0]['message'])) {
        throw new \Exception($response['result'][0]['message']);
      }

      if (empty($response['result'][0]) || !is_array($response['result'][0])) {
        throw new \Exception('No results returned from SNOW API.');
      }

      return reset($response['result'][0]);
    }
    catch (GuzzleException $e) {
      $this->logger->alert('Unable to fetch SNOW data for %site. Message: %message', [
        '%site' => $site_name,
        '%message' => $e->getMessage(),
      ]);
    }
    catch (\Exception $e) {
      $this->logger->alert('Unable to fetch SNOW data for %site. Message: %message', [
        '%site' => $site_name,
        '%message' => $e->getMessage(),
      ]);
      if ($site_name != 'default') {
        return $this->getSnowData('default');
      }
    }
    return NULL;
  }

  /**
   * Add the SNOW API credentials to the request options.
   *
   * The $settings['stanford_profile_snow_auth'] setting picks the method:
   * 'basic' (default) for HTTP basic auth, or 'oauth' for an OAuth2 bearer
   * token. Both use the stanford_profile_snow_api_user and
   * stanford_profile_snow_api_pass settings as the credentials.
   *
   * @param array $options
   *   Guzzle request options.
   *
   * @return array
   *   Request options with the credentials added.
   *
   * @throws \League\OAuth2\Client\Provider\Exception\IdentityProviderException
   *   If the token endpoint returns an error.
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If the token request fails.
   */
  protected function addSnowAuth(array $options): array {
    $method = Settings::get('stanford_profile_snow_auth', self::AUTH_BASIC);
    if ($method === self::AUTH_OAUTH) {
      $options['headers']['Authorization'] = 'Bearer ' . $this->getSnowAccessToken();
      return $options;
    }

    $options['auth'] = [
      Settings::get('stanford_profile_snow_api_user'),
      Settings::get('stanford_profile_snow_api_pass'),
    ];
    return $options;
  }

  /**
   * Get an OAuth2 access token for the SNOW API.
   *
   * Uses the client credentials grant.
   *
   * @return string
   *   Access token.
   *
   * @throws \League\OAuth2\Client\Provider\Exception\IdentityProviderException
   *   If the token endpoint returns an error.
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If the token request fails.
   */
  protected function getSnowAccessToken(): string {
    $provider = new GenericProvider([
      'clientId' => Settings::get('stanford_profile_snow_api_user'),
      'clientSecret' => Settings::get('stanford_profile_snow_api_pass'),
      'urlAccessToken' => Settings::get('stanford_profile_snow_token_url', self::SNOW_TOKEN_URL),
      // Only the token endpoint is used, but the provider requires these.
      'urlAuthorize' => '',
      'urlResourceOwnerDetails' => '',
    ], ['httpClient' => $this->client]);
    return $provider->getAccessToken('client_credentials')->getToken();
  }

  /**
   * Load a node by the UUID value.
   *
   * @param string $uuid
   *   Node uuid.
   *
   * @return \Drupal\node\NodeInterface
   *   Node object.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getNode($uuid) {
    $nodes = $this->entityTypeManager->getStorage('node')
      ->loadByProperties(['uuid' => $uuid]);
    return reset($nodes);
  }

}
