<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * The rows of the repeaters of a form.
 *
 * A repeater is everything between a "repeater_start" and a "superaddons_repeater" field. Every field of a row is a
 * real field of WPForms with its own number (see clone_id), so WPForms itself checks and formats it by its type.
 */
class Yeeaddons_WPForms_Repeater_Rows {
	const BASE     = 1000000;
	const TEMPLATE = 999; // The number of the row that is only the pattern for new rows.
	/** The original forms of this request, while the rows are part of the form. */
	private static $forms = array();
	/** The errors of rows whose repeater can be hidden by conditional logic. */
	private static $waiting = array();

	static function init() {
		$c = __CLASS__;
		add_filter( 'wpforms_frontend_fields_base_level', array( $c, 'take_out_children' ), 5 );
		add_filter( 'wpforms_process_before_form_data', array( $c, 'add_rows' ), 5, 2 );
		add_filter( 'wpforms_entry_preview_form_data', array( $c, 'add_rows_to_preview' ), 5, 2 );
		add_filter( 'wpforms_process_initial_errors', array( $c, 'hold_errors' ), 20, 2 );
		add_action( 'wpforms_process_format_after', array( $c, 'hide_rows' ), 20 );
		add_filter( 'wpforms_process_filter', array( $c, 'write_values' ), 50, 3 );
		add_filter( 'wpforms_entry_preview_fields', array( $c, 'hide_in_preview' ), 10, 2 );
		add_action( 'wpforms_process_entry_saved', array( $c, 'protect_files' ), 9, 4 );
		add_action( 'admin_init', array( $c, 'upload_request' ), 1 );
		// The entries in the dashboard.
		add_filter( 'wpforms_entry_single_data', array( $c, 'view_entry' ) );
		add_filter( 'wpforms_pro_admin_entries_edit_form_data', array( $c, 'edit_form' ) );
		add_filter( 'wpforms_pro_admin_entries_edit_process_before_form_data', array( $c, 'save_form' ), 10, 3 );
		add_filter( 'wpforms_entries_table_fields_disallow', array( $c, 'no_column' ) );
		add_filter( 'wpforms_pro_admin_entries_table_facades_columns_get_field_columns_forbidden_fields', array( $c, 'no_column' ) );
		add_filter( 'wpforms_pro_admin_entries_export_configuration', array( $c, 'export_columns' ) );
		add_filter( 'wpforms_pro_admin_entries_export_ajax_get_entry_fields_data_field', array( $c, 'export_value' ) );
	}
	static function clone_id( $id, $row ) {
		return self::BASE + absint( $id ) * 1000 + absint( $row );
	}
	/** The number of the original field, or 0. */
	static function original_id( $clone_id ) {
		return is_numeric( $clone_id ) && $clone_id > self::BASE ? (int) floor( ( (int) $clone_id - self::BASE ) / 1000 ) : 0;
	}
	/** All repeaters: number of the end field => array( start, end, children ). The children keep their order. */
	static function sections( $fields ) {
		$sections = array();
		$start    = null;
		$children = array();
		foreach ( (array) $fields as $key => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( 'repeater_start' === $type ) {
				$start    = $field;
				$children = array();
			} elseif ( 'superaddons_repeater' === $type ) {
				if ( $start ) {
					$sections[ $field['id'] ] = array( 'start' => $start, 'end' => $field, 'children' => $children );
				}
				$start = null;
			} elseif ( $start && ! in_array( $type, array( 'pagebreak', 'entry-preview', 'captcha', 'payment-total' ), true ) ) {
				$children[ $key ] = $field;
			}
		}
		foreach ( $sections as &$section ) {
			foreach ( $section['children'] as $field ) {
				foreach ( self::inside( $field ) as $id ) {
					if ( isset( $fields[ $id ] ) ) {
						$section['children'][ $id ] = $fields[ $id ];
					}
				}
			}
		}
		return $sections;
	}
	/** The fields in the columns of a Layout field. */
	private static function inside( $field ) {
		$ids = array();
		if ( ! empty( $field['columns'] ) && is_array( $field['columns'] ) ) {
			foreach ( $field['columns'] as $column ) {
				$ids = array_merge( $ids, isset( $column['fields'] ) ? array_values( (array) $column['fields'] ) : array() );
			}
		}
		return $ids;
	}
	/** The fields of one row. Everything that points to another field of the repeater points to the same row. */
	static function row_fields( $section, $row ) {
		$mine   = $section['children'];
		$fields = array();
		foreach ( $mine as $id => $field ) {
			$new = map_deep( $field, function ( $value ) use ( $mine, $row ) {
				if ( ! is_string( $value ) || strpos( $value, 'field_id' ) === false ) {
					return $value;
				}
				return preg_replace_callback( '/(field_id=(["\'])|field_id[-_])(\d+)(?!\d)/', function ( $m ) use ( $mine, $row ) {
					return $m[1] . ( isset( $mine[ $m[3] ] ) ? self::clone_id( $m[3], $row ) : $m[3] );
				}, $value );
			} );
			$new['id'] = (string) self::clone_id( $id, $row );
			if ( ! empty( $new['columns'] ) && is_array( $new['columns'] ) ) {
				foreach ( $new['columns'] as $c => $column ) {
					foreach ( isset( $column['fields'] ) ? (array) $column['fields'] : array() as $k => $child ) {
						$new['columns'][ $c ]['fields'][ $k ] = (string) self::clone_id( $child, $row );
					}
				}
			}
			if ( ! empty( $new['conditionals'] ) && is_array( $new['conditionals'] ) ) {
				foreach ( $new['conditionals'] as $g => $group ) {
					foreach ( (array) $group as $r => $rule ) {
						if ( isset( $rule['field'] ) && isset( $mine[ $rule['field'] ] ) ) {
							$new['conditionals'][ $g ][ $r ]['field'] = (string) self::clone_id( $rule['field'], $row );
						}
					}
				}
			}
			$fields[ self::clone_id( $id, $row ) ] = $new;
		}
		return $fields;
	}
	/** The form with these rows in the place of the original fields. */
	static function with_rows( $form_data, $section, $rows ) {
		$fields = array();
		foreach ( $form_data['fields'] as $key => $field ) {
			if ( isset( $section['children'][ $key ] ) ) {
				continue;
			}
			if ( (string) $field['id'] === (string) $section['end']['id'] ) {
				foreach ( $rows as $row ) {
					$fields += self::row_fields( $section, $row );
				}
			}
			$fields[ $key ] = $field;
		}
		$form_data['fields'] = $fields;
		return $form_data;
	}
	/* ------------------------------------------------------------ settings */
	static function is_pro() {
		return get_option( '_redmuber_item_1504' ) === 'ok';
	}
	/** The number of rows at the start. It is also the smallest number of rows. */
	static function min_rows( $end ) {
		$min = isset( $end['repeater_initial_rows'] ) && is_numeric( $end['repeater_initial_rows'] ) ? (int) $end['repeater_initial_rows'] : 1;
		return min( max( 0, $min ), self::max_rows( $end ) );
	}
	static function max_rows( $end ) {
		if ( isset( $end['repeater_limit'] ) && '' === trim( (string) $end['repeater_limit'] ) && self::is_pro() ) {
			return self::TEMPLATE - 1; // An empty limit is no limit.
		}
		$max = isset( $end['repeater_limit'] ) ? absint( $end['repeater_limit'] ) : 0;
		return $max ? min( $max, self::TEMPLATE - 1 ) : 5;
	}
	/** The number of the field whose value is the number of rows, or 0. */
	static function map_field( $end ) {
		return isset( $end['repeater_initial_rows_map'] ) ? absint( filter_var( $end['repeater_initial_rows_map'], FILTER_SANITIZE_NUMBER_INT ) ) : 0;
	}
	/** "3 guests" is 3. null = nothing is filled in. */
	static function mapped_number( $value ) {
		return is_scalar( $value ) && preg_match( '/\d+/', (string) $value, $found ) ? (int) $found[0] : null;
	}
	/** The numbers of the rows that the visitor sent, within the limits of the form. */
	static function sent_rows( $end, $entry_fields ) {
		$sent = isset( $entry_fields[ $end['id'] ] ) && is_string( $entry_fields[ $end['id'] ] ) ? $entry_fields[ $end['id'] ] : '';
		$rows = array();
		if ( preg_match( '/^\d+(,\d+)*$/', $sent ) ) {
			foreach ( explode( ',', $sent ) as $row ) {
				if ( $row > 0 && $row < self::TEMPLATE ) {
					$rows[ (int) $row ] = (int) $row;
				}
			}
		}
		$min    = self::min_rows( $end );
		$max    = self::max_rows( $end );
		$map    = self::map_field( $end );
		$number = $map && isset( $entry_fields[ $map ] ) ? self::mapped_number( $entry_fields[ $map ] ) : null;
		if ( null !== $number ) {
			$min = $max = min( $number, $max );
		}
		$rows = array_slice( $rows, 0, $max, true );
		for ( $row = 1; count( $rows ) < $min; $row++ ) {
			$rows[ $row ] = $row;
		}
		return array_values( $rows );
	}
	/** A name for the emails: the label, but not the one that the form builder gives. */
	static function label( $section ) {
		foreach ( array( $section['end'], $section['start'] ) as $field ) {
			$label = isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '';
			if ( '' !== $label && ! self::is_default_label( $label ) ) {
				return $label;
			}
		}
		$title = isset( $section['start']['repeater_title'] ) ? sanitize_text_field( $section['start']['repeater_title'] ) : '';
		return '' !== $title ? $title : '#' . $section['end']['id'];
	}
	static function is_default_label( $label ) {
		return in_array( trim( (string) $label ), array( 'End Repeater', 'Repeater Start', 'Begin Repeater', __( 'End Repeater', 'repeater-field-for-wpforms' ), __( 'Repeater Start', 'repeater-field-for-wpforms' ) ), true );
	}
	/** "person 2", as it stands above the row. */
	static function row_title( $section, $number ) {
		$title = isset( $section['start']['repeater_title'] ) ? sanitize_text_field( $section['start']['repeater_title'] ) : '';
		return trim( $title . ( ! empty( $section['start']['repeater_show_number'] ) ? ' ' . $number : '' ) );
	}
	/* ------------------------------------------------------------ the page */
	/** The end field prints the fields of the repeater, so they do not stand in the form a second time. */
	static function take_out_children( $fields ) {
		foreach ( self::sections( $fields ) as $section ) {
			$fields = array_diff_key( $fields, $section['children'] );
		}
		return $fields;
	}
	/** Prints the fields of one row. */
	static function display_row( $form_data, $section, $row ) {
		$form_data = self::with_rows( $form_data, $section, array( $row ) );
		$fields    = self::row_fields( $section, $row );
		$in_layout = array();
		foreach ( $fields as $field ) {
			$in_layout = array_merge( $in_layout, self::inside( $field ) );
		}
		foreach ( $fields as $id => $field ) {
			if ( ! in_array( (string) $id, $in_layout, true ) ) {
				wpforms()->obj( 'frontend' )->render_field( $form_data, $field );
			}
		}
	}
	/** Files are uploaded with the number of the field in the row, and WPForms looks for its settings with the original number. */
	static function upload_request() {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( wp_doing_ajax() && isset( $_REQUEST['action'], $_POST['field_id'] ) && is_string( $_REQUEST['action'] ) && preg_match( '/^wpforms_(upload_chunk|remove_file|file_upload)/', $_REQUEST['action'] ) ) {
			$id = self::original_id( sanitize_text_field( wp_unslash( $_POST['field_id'] ) ) );
			if ( $id ) {
				$name = 'wpforms_' . ( isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0 ) . '_';
				$sent = $name . absint( $_POST['field_id'] );
				if ( isset( $_FILES[ $sent ] ) ) {
					$_FILES[ $name . $id ] = $_FILES[ $sent ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				}
				$_POST['field_id']    = (string) $id;
				$_REQUEST['field_id'] = (string) $id;
			}
		}
		// phpcs:enable
	}
	/* ----------------------------------------------------------- the entry */
	static function add_rows( $form_data, $entry ) {
		if ( empty( $form_data['fields'] ) || empty( $form_data['id'] ) ) {
			return $form_data;
		}
		$sections = self::sections( $form_data['fields'] );
		if ( ! $sections ) {
			return $form_data;
		}
		$sent = isset( $entry['fields'] ) ? (array) $entry['fields'] : (array) $entry;
		$all  = array( 'fields' => $form_data['fields'], 'sections' => $sections, 'rows' => array() );
		foreach ( $sections as $end => $section ) {
			$all['rows'][ $end ] = self::sent_rows( $section['end'], $sent );
			$form_data           = self::with_rows( $form_data, $section, $all['rows'][ $end ] );
		}
		self::$forms[ $form_data['id'] ] = $all;
		return $form_data;
	}
	static function add_rows_to_preview( $form_data, $entry ) {
		return is_array( $form_data ) ? self::add_rows( $form_data, $entry ) : $form_data;
	}
	/** The numbers of all fields in the rows of one repeater. */
	private static function clone_ids( $all, $end ) {
		$ids = array();
		foreach ( $all['rows'][ $end ] as $row ) {
			foreach ( array_keys( $all['sections'][ $end ]['children'] ) as $id ) {
				$ids[] = self::clone_id( $id, $row );
			}
		}
		return $ids;
	}
	/** Whether conditional logic hides a repeater is only known later. Until then its errors wait. */
	static function hold_errors( $errors, $form_data ) {
		$form = $form_data['id'];
		if ( empty( self::$forms[ $form ] ) || empty( $errors[ $form ] ) || empty( $form_data['conditional_fields'] ) ) {
			return $errors;
		}
		foreach ( self::$forms[ $form ]['rows'] as $end => $rows ) {
			if ( ! in_array( (string) $end, array_map( 'strval', $form_data['conditional_fields'] ), true ) ) {
				continue;
			}
			foreach ( self::clone_ids( self::$forms[ $form ], $end ) as $id ) {
				if ( isset( $errors[ $form ][ $id ] ) ) {
					self::$waiting[ $form ][ $end ][ $id ] = $errors[ $form ][ $id ];
					unset( $errors[ $form ][ $id ] );
				}
			}
		}
		return $errors;
	}
	static function hide_rows( $form_data ) {
		$form = $form_data['id'];
		if ( empty( self::$forms[ $form ] ) ) {
			return;
		}
		$process = wpforms()->obj( 'process' );
		foreach ( self::$forms[ $form ]['rows'] as $end => $rows ) {
			if ( ! isset( $process->fields[ $end ]['visible'] ) ) {
				continue;
			}
			$visible = ! empty( $process->fields[ $end ]['visible'] );
			foreach ( self::clone_ids( self::$forms[ $form ], $end ) as $id ) {
				if ( ! $visible ) {
					unset( $process->errors[ $form ][ $id ], $process->fields[ $id ] );
				} elseif ( isset( self::$waiting[ $form ][ $end ][ $id ] ) && ( ! isset( $process->fields[ $id ]['visible'] ) || $process->fields[ $id ]['visible'] ) ) {
					$process->errors[ $form ][ $id ] = self::$waiting[ $form ][ $end ][ $id ];
				}
			}
		}
		unset( self::$waiting[ $form ] );
	}
	/** The end field gets a table with all rows. */
	static function write_values( $fields, $entry, $form_data ) {
		$form = isset( $form_data['id'] ) ? $form_data['id'] : 0;
		if ( empty( self::$forms[ $form ] ) || ! is_array( $fields ) ) {
			return $fields;
		}
		// Added now, so that it runs after the upload fields, which use the last place too and give the files their address.
		if ( ! has_filter( 'wpforms_process_after_filter', array( __CLASS__, 'put_back' ) ) ) {
			add_filter( 'wpforms_process_after_filter', array( __CLASS__, 'put_back' ), PHP_INT_MAX, 3 );
		}
		foreach ( self::$forms[ $form ]['sections'] as $end => $section ) {
			if ( ! isset( $fields[ $end ] ) ) {
				continue;
			}
			$html = '';
			$raw  = array();
			foreach ( self::$forms[ $form ]['rows'][ $end ] as $i => $row ) {
				$cells = array();
				foreach ( $section['children'] as $id => $child ) {
					$clone = self::clone_id( $id, $row );
					$text  = self::text_of( $fields, $clone, $form_data );
					if ( '' !== $text ) {
						$name            = isset( $child['label'] ) && '' !== trim( $child['label'] ) ? sanitize_text_field( $child['label'] ) : '#' . $id;
						$cells[ $id ]    = array( 'name' => $name, 'html' => $text );
						$raw[ $i ][ $id ] = array( 'name' => $name, 'value' => isset( $fields[ $clone ]['value'] ) ? $fields[ $clone ]['value'] : '' );
					}
				}
				$html .= self::row_table( self::row_title( $section, $i + 1 ), $cells, $i );
			}
			$datas = array( 'count' => count( self::$forms[ $form ]['rows'][ $end ] ), 'id' => self::$forms[ $form ]['rows'][ $end ], 'fields' => array_keys( $section['children'] ), 'rows' => $raw );
			$fields[ $end ]['name']      = self::label( $section );
			$fields[ $end ]['value']     = apply_filters( 'yeeaddons_wp_repeater_format', $html, $datas, $entry );
			$fields[ $end ]['value_raw'] = $raw;
		}
		return $fields;
	}
	/** The value of a field as HTML, in the same way as in the emails of WPForms. */
	private static function text_of( $fields, $id, $form_data ) {
		if ( ! isset( $fields[ $id ]['value'] ) || ! is_scalar( $fields[ $id ]['value'] ) || '' === trim( (string) $fields[ $id ]['value'] ) ) {
			return '';
		}
		$text = apply_filters( 'wpforms_html_field_value', $fields[ $id ]['value'], $fields[ $id ], $form_data, 'email-html' );
		$text = is_scalar( $text ) ? trim( (string) $text ) : '';
		if ( $text === trim( (string) $fields[ $id ]['value'] ) && preg_match( '/^https?:\/\/\S+$/', $text ) ) {
			$text = '<a href="' . esc_url( $text ) . '">' . esc_html( $text ) . '</a>';
		}
		return str_replace( array( "\r\n", "\r", "\n" ), '<br>', wp_kses_post( $text ) );
	}
	private static function row_table( $title, $cells, $i ) {
		if ( ! $cells ) {
			return '';
		}
		$html = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;' . ( $i ? 'border-top:1px solid #e2e2e2;margin-top:10px;' : '' ) . '">';
		if ( '' !== $title ) {
			$html .= '<tr><td colspan="2" style="padding:10px 0 4px;font-weight:bold;">' . esc_html( $title ) . '</td></tr>';
		}
		foreach ( $cells as $cell ) {
			$html .= '<tr><td style="padding:6px 14px 6px 0;width:38%;vertical-align:top;"><strong>' . esc_html( $cell['name'] ) . '</strong></td><td style="padding:6px 0;vertical-align:top;">' . $cell['html'] . '</td></tr>';
		}
		return $html . '</table>';
	}
	/**
	 * After the payment: the emails, the entry and other plugins see the original form with the table. A smart tag of a
	 * repeated field gives the values of all rows. Prices and files stay in the entry with the number of their row.
	 */
	static function put_back( $fields, $entry, $form_data ) {
		$form = $form_data['id'];
		$process = wpforms()->obj( 'process' );
		// With an error the form comes back, and WPForms needs the fields of the rows to show it.
		if ( empty( self::$forms[ $form ] ) || ! is_array( $fields ) || ! empty( $process->errors[ $form ] ) ) {
			return $fields;
		}
		$fields   = self::write_values( $fields, $entry, $form_data );
		$all      = self::$forms[ $form ];
		$children = array();
		foreach ( $all['sections'] as $end => $section ) {
			foreach ( $section['children'] as $id => $child ) {
				$children[ $id ] = $all['rows'][ $end ];
			}
		}
		$new = array();
		foreach ( $all['fields'] as $id => $field ) {
			if ( ! isset( $children[ $id ] ) ) {
				if ( isset( $fields[ $id ] ) ) {
					$new[ $id ] = $fields[ $id ];
				}
				continue;
			}
			$values = array();
			$keep   = array();
			foreach ( $children[ $id ] as $row ) {
				$clone = self::clone_id( $id, $row );
				if ( isset( $fields[ $clone ]['value'] ) && is_scalar( $fields[ $clone ]['value'] ) && '' !== trim( (string) $fields[ $clone ]['value'] ) ) {
					$values[] = $fields[ $clone ]['value'];
				}
				if ( isset( $fields[ $clone ] ) && ( 'file-upload' === $field['type'] || strpos( $field['type'], 'payment-' ) === 0 || isset( $fields[ $clone ]['amount'] ) ) ) {
					$keep[ $clone ] = $fields[ $clone ];
				}
			}
			$new[ $id ] = array(
				'name'  => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
				// "Friday, Saturday" stays together: then every row gets a line of its own.
				'value' => strpos( implode( '', $values ), "\n" ) === false && 'file-upload' !== $field['type'] ? implode( ', ', $values ) : implode( "\n", array_map( function ( $value ) {
					return preg_replace( '/\s*\n\s*/', ', ', trim( (string) $value ) );
				}, $values ) ),
				'id'    => absint( $id ),
				'type'  => 'text',
			);
			$new += $keep;
		}
		$ids = array_flip( array_keys( $children ) );
		if ( isset( $process->form_data['fields'] ) && (int) $process->form_data['id'] === (int) $form ) {
			$process->form_data['fields'] = array_diff_key( $all['fields'], $ids );
			// "Attach these uploads to the email" names the original fields.
			foreach ( ! empty( $process->form_data['settings']['notifications'] ) ? (array) $process->form_data['settings']['notifications'] : array() as $n => $notification ) {
				foreach ( ! empty( $notification['file_upload_attachment_fields'] ) ? (array) $notification['file_upload_attachment_fields'] : array() as $id ) {
					foreach ( isset( $children[ $id ] ) ? $children[ $id ] : array() as $row ) {
						$process->form_data['settings']['notifications'][ $n ]['file_upload_attachment_fields'][] = self::clone_id( $id, $row );
					}
				}
			}
			if ( ! empty( $process->form_data['conditional_fields'] ) ) {
				$process->form_data['conditional_fields'] = array_values( array_filter( $process->form_data['conditional_fields'], function ( $id ) {
					return ! self::original_id( $id );
				} ) );
			}
		}
		// Fields that other plugins added to the entry.
		foreach ( $fields as $id => $field ) {
			if ( ! isset( $all['fields'][ $id ] ) && ! self::original_id( $id ) ) {
				$new[ $id ] = $field;
			}
		}
		return $new;
	}
	/** The table of a repeater as text, one line per answer. */
	static function plain( $html ) {
		$text = preg_replace( array( '/<br\s*\/?>/i', '/<\/strong>\s*<\/td>\s*<td[^>]*>/i', '/<\/tr>/i', '/<\/table>/i' ), array( ' ', ': ', "\n", "\n" ), (string) $html );
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
	}
	/** The table shows the rows, so the single fields between start and end stay out. */
	static function view_entry( $fields ) {
		$inside = false;
		foreach ( is_array( $fields ) ? $fields : array() as $id => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( 'repeater_start' === $type ) {
				$inside = true;
			} elseif ( 'superaddons_repeater' === $type ) {
				$inside = false;
			}
			if ( $inside ) {
				unset( $fields[ $id ] );
			}
		}
		return $fields;
	}
	/** Rows are shown on the edit page but cannot be changed there. */
	static function edit_form( $form_data ) {
		foreach ( self::sections( isset( $form_data['fields'] ) ? $form_data['fields'] : array() ) as $end => $section ) {
			$form_data['fields']                  = array_diff_key( $form_data['fields'], $section['children'] );
			$form_data['fields'][ $end ]['label'] = self::label( $section );
		}
		return $form_data;
	}
	/** WPForms only keeps values whose field is in the form, so the values of the rows get one here. */
	static function save_form( $form_data, $entry, $saved ) {
		$sections = self::sections( isset( $form_data['fields'] ) ? $form_data['fields'] : array() );
		$values   = isset( $saved->fields ) ? wpforms_decode( $saved->fields ) : array();
		if ( ! $sections || ! is_array( $values ) ) {
			return $form_data;
		}
		$fields = array();
		foreach ( $form_data['fields'] as $id => $field ) {
			$in_row = false;
			foreach ( $sections as $section ) {
				$in_row = $in_row || isset( $section['children'][ $id ] );
			}
			$fields[ $id ] = $in_row ? array( 'id' => $id, 'type' => 'repeater_start', 'label' => isset( $field['label'] ) ? $field['label'] : '' ) : $field;
			foreach ( $in_row ? array_keys( $values ) : array() as $value ) {
				if ( self::original_id( $value ) === (int) $id ) {
					$fields[ $value ] = array( 'id' => $value, 'type' => 'repeater_start', 'label' => '' );
				}
			}
		}
		$form_data['fields'] = $fields;
		return $form_data;
	}
	static function no_column( $types ) {
		$types[] = 'repeater_start';
		return $types;
	}
	/** The start of a repeater has no value, so it is no column in the export. */
	static function export_columns( $configuration ) {
		if ( is_array( $configuration ) ) {
			$configuration['disallowed_fields'] = self::no_column( isset( $configuration['disallowed_fields'] ) ? (array) $configuration['disallowed_fields'] : array() );
		}
		return $configuration;
	}
	static function export_value( $field ) {
		if ( ! empty( $field['value'] ) && isset( $field['type'] ) && 'superaddons_repeater' === $field['type'] ) {
			$field['value'] = self::plain( $field['value'] );
		}
		return $field;
	}
	static function hide_in_preview( $fields, $form_data ) {
		foreach ( is_array( $fields ) ? $fields : array() as $id => $field ) {
			if ( self::original_id( $id ) || ( isset( $field['type'] ) && 'repeater_start' === $field['type'] ) ) {
				unset( $fields[ $id ] );
			}
		}
		return $fields;
	}
	/** Files with restricted access: the rule belongs to the original field. */
	static function protect_files( $fields, $entry, $form_data, $entry_id ) {
		$rules = wpforms()->obj( 'file_restrictions' );
		$files = wpforms()->obj( 'protected_files' );
		if ( ! is_object( $rules ) || ! is_object( $files ) || ! method_exists( $rules, 'get_restriction' ) || ! method_exists( $files, 'create_protection' ) ) {
			return;
		}
		foreach ( (array) $fields as $id => $field ) {
			$original = self::original_id( $id );
			if ( ! $original || empty( $field['type'] ) || 'file-upload' !== $field['type'] ) {
				continue;
			}
			$rule = $rules->get_restriction( $form_data['id'], $original );
			foreach ( $rule ? (array) ( ! empty( $field['value_raw'] ) ? $field['value_raw'] : array( $field ) ) : array() as $file ) {
				if ( ! empty( $file['protection_hash'] ) ) {
					$files->create_protection( array( 'entry_id' => (int) $entry_id, 'form_id' => (int) $form_data['id'], 'restriction_id' => $rule['id'], 'hash' => $file['protection_hash'], 'file' => $file['file'] ) );
				}
			}
		}
	}
}
Yeeaddons_WPForms_Repeater_Rows::init();
