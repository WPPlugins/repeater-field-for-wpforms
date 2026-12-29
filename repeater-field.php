<?php
if (!defined('ABSPATH'))
	exit; // Exit if accessed directly
/**
 * Pagebreak field.
 *
 * @since 1.0.0
 */
class Yeeaddons_WPForms_Field_Repeater extends WPForms_Field
{
	/**
	 * Primary class constructor.
	 *
	 * @since 1.0.0
	 */
	public function init()
	{
		// Define field type information.
		$this->name = 'End Repeater';
		$this->type = 'superaddons_repeater';
		$this->icon = 'fa-list-ul';
		$this->order = 550;
		$this->group = 'standard';
		$this->hooks();
	}
	/**
	 * Hooks.
	 *
	 * @since 1.7.1
	 */
	private function hooks()
	{
		add_action('init', array($this, 'load_translations'));
		// Before the script of the conditional logic, which works with the rules of the rows.
		add_action('wpforms_frontend_js', array($this, 'frontend_js'), 5);
		add_action('wpforms_frontend_css', array($this, 'frontend_css'));
		add_action('wpforms_builder_enqueues', array($this, 'backend_css'));
		add_action('admin_enqueue_scripts', array($this, 'entry_css'));
		add_filter('wpforms_get_form_fields_allowed', [$this, 'form_fields_allowed']);
		add_filter("wpforms_field_properties_{$this->type}", array($this, 'hide_default_label'), 10, 2);
		add_filter('wpforms_html_field_value', array($this, 'html_email_value'), 10, 4);
		add_filter('wpforms_plaintext_field_value', array($this, 'plain_email_value'), 10, 2);
		add_filter('wpforms_pro_fields_entry_preview_is_field_support_preview', array($this, 'support_preview'), 10, 3);
	}
	public function load_translations()
	{
		$this->name = esc_html__('End Repeater', 'repeater-field-for-wpforms');
	}
	/** "End Repeater" is the name in the form builder, not a text for visitors. */
	public function hide_default_label($properties, $field)
	{
		if (isset($properties['label']['value']) && Yeeaddons_WPForms_Repeater_Rows::is_default_label($properties['label']['value'])) {
			$properties['label']['disabled'] = true;
		}
		return $properties;
	}
	public function support_preview($supported, $value, $field)
	{
		return isset($field['type']) && $field['type'] === $this->type ? true : $supported;
	}
	public function form_fields_allowed($allowed_field_types)
	{
		if (is_admin() && isset($_GET['section']) && $_GET['section'] == 'webhooks') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$allowed_field_types[] = 'superaddons_repeater';
		}
		return $allowed_field_types;
	}
	private function is_needed($forms)
	{
		return wpforms()->obj('frontend')->assets_global() || true === wpforms_has_field_type($this->type, $forms, true);
	}
	function frontend_js($forms)
	{
		if ($this->is_needed($forms)) {
			wp_enqueue_script('wpforsm_repeater', WPFORMS_REPEATER_FIELD_PLUGIN_URL . 'libs/wp_repeater.js', array('jquery'), WPFORMS_REPEATER_FIELD_VERSION, true);
		}
	}
	function frontend_css($forms)
	{
		if ($this->is_needed($forms)) {
			wp_enqueue_style('repeater_icon', WPFORMS_REPEATER_FIELD_PLUGIN_URL . 'libs/css/repeatericons.css', array(), WPFORMS_REPEATER_FIELD_VERSION);
			wp_enqueue_style('wpforsm_repeater', WPFORMS_REPEATER_FIELD_PLUGIN_URL . 'libs/wp_repeater.css', array(), WPFORMS_REPEATER_FIELD_VERSION);
		}
	}
	function backend_css()
	{
		wp_enqueue_style('yeeaddons_wpforsm_repeater_backend', WPFORMS_REPEATER_FIELD_PLUGIN_URL . 'libs/wp_repeater_backend.css', array(), WPFORMS_REPEATER_FIELD_VERSION);
	}
	function entry_css()
	{
		if (wpforms_is_admin_page()) {
			$this->backend_css();
		}
	}
	/**
	 * Field preview inside the builder.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field
	 */
	public function field_preview($field)
	{
		?>
		<div class="wpforms-pagebreak-divider"><span
				class="pagebreak-label"><?php esc_html_e("End Repeater", "repeater-field-for-wpforms") ?><span
					class="wpforms-pagebreak-title"></span></span><span class="line"></span></div>
			<?php
	}
	function add_options($type, $field)
	{
		$output = "";
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug' => 'repeater_add_button',
				'value' => esc_html__('Add button text', 'repeater-field-for-wpforms'),
			),
			false
		);
		$fld = $this->field_element(
			'text',
			$field,
			array(
				'slug' => 'repeater_add_button',
				'value' => !empty($field['repeater_add_button']) ? $field['repeater_add_button'] : 'Add more...',
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug' => 'repeater_add_button',
				'content' => $lbl . $fld,
			)
		);
		//
		$settings = "";
		$settings = apply_filters("yeeaddons_wpforms_repeater_settings", $settings, $field);
		$output .= $settings;
		echo $output; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped        
	}
	public function field_options($field)
	{
		/*
		 * Basic field options.
		 */
		// Options open markup.
		$args = array(
			'markup' => 'open',
		);
		$this->field_option('basic-options', $field, $args);
		$this->field_option('label', $field);
		$this->add_options('repeater', $field);
		// Options close markup.
		$args = array(
			'markup' => 'close',
		);
		$this->field_option('basic-options', $field, $args);
		/*
		 * Advanced field options.
		 */
		// Options open markup.
		$args = [
			'markup' => 'open',
		];
		$this->field_option('advanced-options', $field, $args);
		// Custom CSS classes.
		$this->field_option('css', $field);
		// Options close markup.
		$args = [
			'markup' => 'close',
		];
		$this->field_option('advanced-options', $field, $args);
	}
	/**
	 * The rows, the button and the pattern for new rows.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field      Field data and settings.
	 * @param array $field_atts Field attributes.
	 * @param array $form_data  Form data and settings.
	 */
	public function field_display($field, $field_atts, $form_data)
	{
		$rows = 'Yeeaddons_WPForms_Repeater_Rows';
		$sections = $rows::sections($form_data['fields']);
		if (empty($sections[$field['id']])) {
			return;
		}
		$section = $sections[$field['id']];
		$primary = $field['properties']['inputs']['primary'];
		$min = $rows::min_rows($field);
		$max = $rows::max_rows($field);
		$map = $rows::map_field($field);
		$numbers = $min ? range(1, $min) : array();
		// The form comes back with an error, and without AJAX: show what the visitor sent.
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
		if (isset($_POST['wpforms']['id'], $_POST['wpforms']['fields']) && is_array($_POST['wpforms']['fields']) && absint($_POST['wpforms']['id']) === absint($form_data['id']) && !wp_doing_ajax()) {
			$numbers = $rows::sent_rows($field, wp_unslash($_POST['wpforms']['fields']));
		}
		// phpcs:enable
		$button = isset($field['repeater_add_button']) && '' !== trim($field['repeater_add_button']) ? $field['repeater_add_button'] : __('Add more...', 'repeater-field-for-wpforms');
		$ids = array_map('strval', array_keys($section['children']));
		?>
		<div class="repeater-field-warp-item-data" data-min="<?php echo absint($min); ?>" data-limit="<?php echo absint($max); ?>"
			data-map="<?php echo $map ? absint($map) : ''; ?>" data-fields="<?php echo esc_attr(implode(',', $ids)); ?>">
			<div class="repeater-field-warp-item">
				<?php
				foreach ($numbers as $i => $row) {
					$this->display_row($form_data, $section, $row, $i + 1);
				}
				?>
			</div>
			<div class="repeater-field-footer"><a href="#" role="button" class="wpforms-repeater-field-button-add<?php echo $map || count($numbers) >= $max ? ' hidden' : ''; ?>"><?php echo esc_html($button); ?></a></div>
			<input type="hidden" id="<?php echo esc_attr($primary['id']); ?>" class="wpforms-field-repeater-data" name="<?php echo esc_attr($primary['attr']['name']); ?>" value="<?php echo esc_attr(implode(',', $numbers)); ?>">
			<template class="wpforms-repeater-template"><?php $this->display_row($form_data, $section, $rows::TEMPLATE, 1); ?></template>
		</div>
		<?php
	}
	private function display_row($form_data, $section, $row, $number)
	{
		$start = $section['start'];
		$title = isset($start['repeater_title']) ? trim($start['repeater_title']) : '';
		$size = !empty($start['size']) ? $start['size'] : 'medium';
		?>
		<div class="repeater-field-item" data-row="<?php echo absint($row); ?>">
			<div class="repeater-field-header">
				<div class="repeater-field-header wpforms-repeater-field-<?php echo esc_attr($size); ?>">
					<div class="repeater-field-header-title"><?php echo esc_html($title); ?> <?php if (!empty($start['repeater_show_number'])) { ?><span class="repeater-field-header-count"><?php echo absint($number); ?></span><?php } ?></div>
					<div class="repeater-field-header-acctions">
						<ul>
							<li><i class="repeater-icon icon-down-open repeater-field-header-acctions-toogle" role="button" tabindex="0" aria-expanded="true" aria-label="<?php esc_attr_e('Open or close this row', 'repeater-field-for-wpforms'); ?>"></i></li>
							<li><i class="repeater-icon icon-cancel-1 repeater-field-header-acctions-remove" role="button" tabindex="0" aria-label="<?php esc_attr_e('Remove this row', 'repeater-field-for-wpforms'); ?>"></i></li>
						</ul>
					</div>
				</div>
			</div>
			<div class="repeater-field-content">
				<div class="container-repeater-field" data-id="<?php echo absint($row); ?>"><?php Yeeaddons_WPForms_Repeater_Rows::display_row($form_data, $section, $row); ?></div>
			</div>
		</div>
		<?php
	}
	/** A page from a cache can still have the form of an older version, whose rows this version cannot read. */
	public function validate($field_id, $field_submit, $form_data)
	{
		if (!is_string($field_submit) || ('' !== $field_submit && !preg_match('/^\d+(,\d+)*$/', $field_submit))) {
			wpforms()->obj('process')->errors[$form_data['id']][$field_id] = esc_html__('Please reload the page and fill in the form again.', 'repeater-field-for-wpforms');
		}
	}
	/** The value is written later, when the fields of all rows are ready. */
	public function format($field_id, $field_submit, $form_data)
	{
		wpforms()->obj('process')->fields[$field_id] = array(
			'name' => isset($form_data['fields'][$field_id]['label']) ? sanitize_text_field($form_data['fields'][$field_id]['label']) : '',
			'value' => '',
			'id' => absint($field_id),
			'type' => $this->type,
		);
	}
	public function html_email_value($val, $field, $form_data = array(), $context = '')
	{
		if (empty($field['value']) || empty($field['type']) || $field['type'] !== $this->type) {
			return $val;
		}
		return in_array($context, array('entry-table', 'email-plain'), true) ? nl2br(esc_html(Yeeaddons_WPForms_Repeater_Rows::plain($field['value']))) : wp_kses_post($field['value']);
	}
	public function plain_email_value($val, $field)
	{
		return !empty($field['value']) && !empty($field['type']) && $field['type'] === $this->type ? Yeeaddons_WPForms_Repeater_Rows::plain($field['value']) : $val;
	}
}
new Yeeaddons_WPForms_Field_Repeater();
