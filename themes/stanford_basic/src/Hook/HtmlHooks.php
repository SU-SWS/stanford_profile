<?php

declare(strict_types=1);

namespace Drupal\stanford_basic\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\CurrentPathStack;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\path_alias\AliasManagerInterface;

/**
 * Adds page, section and theme setting variables to the html template.
 */
class HtmlHooks {

  public function __construct(
    protected PathMatcherInterface $pathMatcher,
    protected CurrentPathStack $currentPathStack,
    protected AliasManagerInterface $aliasManager,
    protected ThemeManagerInterface $themeManager,
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected ThemeSettingsProvider $themeSettingsProvider,
  ) {}

  /**
   * Prepares variables for the html.html.twig template.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(&$variables): void {
    $favicon = $this->themeSettingsProvider->getSetting('favicon') ?: [];
    $variables['custom_favicon'] = isset($favicon['use_default']) && !$favicon['use_default'] && !empty($favicon['path']);

    try {
      $variables['is_front'] = $this->pathMatcher->isFrontPage();
    }
    catch (\Exception $e) {
      // If the database is not yet available, set default values for these
      // variables.
      $variables['is_front'] = FALSE;
    }

    // If we're on the front page.
    if (!$variables['is_front']) {
      // Add unique classes for each page and website section.
      $path = $this->currentPathStack->getPath();
      $alias = $this->aliasManager->getAliasByPath($path);
      $alias = trim($alias, '/');
      if (!empty($alias)) {
        $name = str_replace('/', '-', $alias);
        $variables['attributes']['class'][] = 'page-' . $name;
        [$section] = explode('/', $alias, 2);
        if (!empty($section)) {
          $variables['attributes']['class'][] = 'section-' . $section;
        }
      }
    }

    // Add cachability metadata.
    $theme_name = $this->themeManager->getActiveTheme()->getName();
    $theme_settings_config = $this->configFactory->get($theme_name . '.settings');
    CacheableMetadata::createFromRenderArray($variables)
      ->addCacheableDependency($theme_settings_config)
      ->applyTo($variables);
    // Union all theme setting variables to the html.html.twig template.
    $variables += $theme_settings_config->getOriginal();

    // The base path.
    $variables['base_path'] = base_path();

    // Add global google analytics tracker if the site is on Acquia.
    if (isset($_ENV['AH_SITE_ENVIRONMENT'])) {
      $variables['add_global_ga'] = TRUE;
      if ($this->moduleHandler->moduleExists('google_analytics')) {
        $ga_settings = $this->configFactory->get('google_analytics.settings');
        CacheableMetadata::createFromRenderArray($variables)
          ->addCacheableDependency($ga_settings)
          ->addCacheContexts(['url.path'])
          ->applyTo($variables);

        // Respect the GA module's page visibility settings so paths excluded
        // there are not tracked by the global tracker either.
        $variables['add_global_ga'] = $this->gaTracksCurrentPath($ga_settings);
        $variables['ga_module_enabled'] = $variables['add_global_ga'] && !empty($ga_settings->get('account'));
      }
    }
  }

  /**
   * Check the current path against the GA module's page visibility settings.
   *
   * Mirrors the request path check in google_analytics_page_attachments().
   *
   * @param \Drupal\Core\Config\ImmutableConfig $ga_settings
   *   The google_analytics.settings config.
   *
   * @return bool
   *   TRUE if the current path should be tracked.
   */
  protected function gaTracksCurrentPath(ImmutableConfig $ga_settings): bool {
    $pages = mb_strtolower((string) $ga_settings->get('visibility.request_path_pages'));
    if ($pages === '') {
      return TRUE;
    }

    $path = $this->currentPathStack->getPath();
    $alias = mb_strtolower($this->aliasManager->getAliasByPath($path));
    $match = $this->pathMatcher->matchPath($alias, $pages)
      || ($path !== $alias && $this->pathMatcher->matchPath($path, $pages));

    // Mode 0: track every page except those listed. Mode 1: only those listed.
    $mode = (int) $ga_settings->get('visibility.request_path_mode');
    return $mode === 0 ? !$match : $match;
  }

}
