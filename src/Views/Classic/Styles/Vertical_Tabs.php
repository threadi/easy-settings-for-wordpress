<?php
/**
 * File for an object to handle the output of settings with horizontal tabs.
 *
 * @package easy-settings-for-wordpress
 */

declare(strict_types=1);

namespace easySettingsForWordPress\Views\Classic\Styles;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Helper;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Settings;
use easySettingsForWordPress\Views\Classic\Styling_Base;

/**
 * Object to handle the output of settings with horizontal tabs.
 */
class Vertical_Tabs extends Styling_Base {
	/**
	 * The internal name of this styling.
	 *
	 * @var string
	 */
	protected string $name = 'vertical_tabs';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings_obj The settings object.
	 */
	public function __construct( Settings $settings_obj ) {
		$this->settings_obj = $settings_obj;
	}

	/**
	 * Add our styling.
	 *
	 * @return void
	 */
	public function add_styles(): void {
		// add backend CSS.
		wp_enqueue_style(
			$this->get_settings_obj()->get_slug() . '-' . $this->get_name() . '-settings',
			$this->get_settings_obj()->get_url() . 'assets/vertical_tabs.css',
			array(),
			Helper::get_file_version( $this->get_settings_obj()->get_path() . 'assets/vertical_tabs.css', $this->get_settings_obj() ),
		);
	}

	/**
	 * Show the navigation for this styling.
	 *
	 * @return void
	 */
	public function show_nav(): void {
		// bail on missing capabilities.
		if ( ! current_user_can( $this->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// set active main tab.
		$main_active_tab = false;

		// set active sub tab.
		$sub_active_tab = false;

		// get requested page.
		$page = filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// bail if page is not called.
		if ( is_null( $page ) ) {
			return;
		}

		// get the requested page.
		$page_obj = $this->get_settings_obj()->get_page( $page );

		// bail if page could not be found.
		if ( ! $page_obj instanceof Page ) {
			return;
		}

		// get the main tab from request.
		$current_tab = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// get sub tab from request.
		$current_sub_tab = filter_input( INPUT_GET, 'subtab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// check whether the navigation of the tabs should be shown (not for a single tab, see Settings::set_show_single_tab()).
		$show_nav = $this->get_settings_obj()->is_tab_navigation_visible( $page_obj->get_tabs() );

		// without navigation the single visible tab is the active tab.
		if ( ! $show_nav ) {
			$visible_tabs    = $this->get_settings_obj()->get_visible_tabs( $page_obj->get_tabs() );
			$main_active_tab = $visible_tabs[0] ?? false;
		}

		?>
		<div class="wrap easy-settings-for-wordpress">
			<h1 class="wp-heading-inline"><?php echo esc_html( $this->get_settings_obj()->get_title() ); ?></h1>
			<?php $this->show_search(); ?>
			<div>
				<?php
				if ( $show_nav ) {
					?>
				<nav class="nav-tab-wrapper">
					<?php
					// loop through the tabs.
					foreach ( $page_obj->get_tabs() as $tab ) {
						// ignore if tab should be a menu item.
						if ( $tab->is_show_in_menu() ) {
							continue;
						}

						// set additional classes.
						$css_classes = '';

						// check for the current tab.
						if ( $tab->is_current() ) {
							$main_active_tab = $tab;
							$css_classes    .= ' nav-tab-active';
						} elseif ( is_null( $current_tab ) && $tab === $page_obj->get_default_tab() ) {
							$main_active_tab = $tab;
							$css_classes    .= ' nav-tab-active';
						}

						if ( ! empty( $tab->get_tab_class() ) ) {
							$css_classes .= ' ' . $tab->get_tab_class();
						}

						// get URL for this tab.
						$url    = add_query_arg(
							array(
								'page' => $page,
								'tab'  => $tab->get_name(),
							),
							$this->get_settings_obj()->get_admin_base_url() . $this->get_settings_obj()->get_menu_parent_slug()
						);
						$target = $tab->get_url_target();
						if ( ! empty( $tab->get_url() ) ) {
							$url = $tab->get_url();
						}

						// output a non-linked tab.
						if ( $tab->is_not_linked() ) {
							// output.
							?>
							<span class="nav-tab<?php echo esc_attr( $css_classes ); ?>"><?php echo wp_kses_post( $tab->get_title() ); ?></span>
							<?php
							continue;
						}

						// output.
						?>
						<a href="<?php echo esc_url( $url ); ?>" target="<?php echo esc_attr( $target ); ?>" class="nav-tab<?php echo esc_attr( $css_classes ); ?>"><?php echo esc_html( $tab->get_title() ); ?></a>
						<?php

						// show sub-tabs of the active tab as breadcrumb-like sub-navigation.
						$sub_tabs = $main_active_tab ? $main_active_tab->get_tabs() : array();
						if ( ! empty( $sub_tabs ) && $tab === $main_active_tab ) {
							?>
							<nav>
							<?php
							foreach ( $sub_tabs as $sub_tab ) {
								// get URL for this tab.
								$url    = add_query_arg(
									array(
										'page'   => $page,
										'tab'    => $main_active_tab->get_name(),
										'subtab' => $sub_tab->get_name(),
									),
									$this->get_settings_obj()->get_admin_base_url() . $this->get_settings_obj()->get_menu_parent_slug()
								);
								$target = $sub_tab->get_url_target();
								if ( ! empty( $sub_tab->get_url() ) ) {
									$url = $sub_tab->get_url();
								}

								// collect classes.
								$css_classes = '';

								// check for the current tab.
								if ( $sub_tab->is_current_sub_tab() ) {
									$sub_active_tab = $sub_tab;
									$css_classes   .= 'active';
								} elseif ( is_null( $current_sub_tab ) && $sub_tab === $main_active_tab->get_default_tab() ) {
									$sub_active_tab = $sub_tab;
									$css_classes   .= 'active';
								}

								if ( ! empty( $sub_tab->get_tab_class() ) ) {
									$css_classes .= ' ' . $sub_tab->get_tab_class();
								}

								// output.
								?>
								<a
										href="<?php echo esc_url( $url ); ?>"
										target="<?php echo esc_attr( $target ); ?>"
										class="nav-tab <?php echo esc_attr( $css_classes ); ?>"><?php echo esc_html( $sub_tab->get_title() ); ?></a>
								<?php
							}
							?>
							</nav>
							<?php
						}
					}
					?>
				</nav>
					<?php
				}
				?>

				<div class="tab-content">
					<?php $this->show_tab_contents( $main_active_tab, $sub_active_tab ); ?>
					<?php $this->show_search_results(); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
