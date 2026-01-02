<?php
/*
Plugin Name: CityBoost
Description: CityBoost
Author: Faraz Ahmed
Author URI: https://farazthewebguy.com
Version: 1.5
Text Domain: sp_seo_page_creator
*/

// block direct access
defined('ABSPATH') or die('No script kiddies please!');

// includes
require_once(plugin_dir_path( __FILE__ ).'get_cities.php');

// add menu
add_action('admin_menu', 'sp_seo_page_creator_menu', 11);
function sp_seo_page_creator_menu() {
	add_menu_page('CityBoost', 'CityBoost', 'manage_options', 'sp_seo_page_creator', 'sp_seo_page_creator_page');
}

// admin scripts for select2
add_action('admin_enqueue_scripts', 'sp_seo_page_creator_admin_enqueue_scripts');
function sp_seo_page_creator_admin_enqueue_scripts() {
	// CSS
	wp_enqueue_style('sp-select2', plugin_dir_url( __FILE__ ).'assets/css/select2.min.css', array(), '1.1');
		
	// JS
	wp_enqueue_script('sp-select2', plugin_dir_url( __FILE__ ).'assets/js/select2.min.js', array('jquery'), '1.1', true);
	
	// Localize the script with new data
	wp_register_script('sp-custom', plugin_dir_url( __FILE__ ).'assets/js/custom.js', array('sp-select2'), '1.2', true);
	$sp_cities_json = array('data' => sp_cities_json());
	$sp_states_json = array('data' => sp_states_json());
	wp_localize_script('sp-custom', 'ajax_object', array('ajax_url' => admin_url('admin-ajax.php')));
	wp_localize_script('sp-custom', 'sp_cities_json', $sp_cities_json);
	wp_localize_script('sp-custom', 'sp_states_json', $sp_states_json);
	wp_enqueue_script('sp-custom');
	
}

// plugin options
function sp_seo_page_creator_page() {

	set_time_limit(0);
	if (isset($_POST['sp_submit'])) {
		$errors = '';
		$sp_page_to_copy = intval($_POST['sp_page_to_copy']);
		$sp_option = $_POST['sp_option'];
		$sp_states = $_POST['sp_states'] ?: array();
		if(!empty($_POST['sp_manually_cities']))
		{
		$sp_manually_cities = explode(',',$_POST['sp_manually_cities']);	
		}
		
		$sp_cities = $_POST['sp_cities'] ?: array();
		if(!empty($sp_manually_cities))
		{
			$sp_cities = $sp_manually_cities;
		} 
		


		$sp_title_prefix = $_POST['sp_title_prefix'] ?: '';
		$sp_title_postfix = $_POST['sp_title_postfix'] ?: '';
		
		if (!$sp_page_to_copy) $errors .= '<p>'.__('Select A Page to Copy.', 'sp_seo_page_creator').'</p>';
		if (!$sp_option) $errors .= '<p>'.__('Select An Option.', 'sp_seo_page_creator').'</p>';
		if ($sp_option == 'States' && empty($sp_states)) $errors .= '<p>'.__('Select A State.', 'sp_seo_page_creator').'</p>';
		if ($sp_option == 'State_Cities' && empty($sp_cities)) $errors .= '<p>'.__('Select A City.', 'sp_seo_page_creator').'</p>';
		
		if ($errors != '') {
			echo '<div class="error notice">'.$errors.'</div>';
		}
		else {
			global $wpdb;
			$post_id = $sp_page_to_copy;
			$post = get_post($post_id);
			
			/*
			 * if you don't want current user to be the new post author,
			 * then change next couple of lines to this: $new_post_author = $post->post_author;
			 */
			$current_user = wp_get_current_user();
			//$new_post_author = $current_user->ID;
			$new_post_author = $post->post_author;
			
			if (isset($post) && $post != null) {
				if ($sp_option == 'Cities') {
					$sp_cities = sp_get_cities();
				}
				else if ($sp_option == 'States') {
					$sp_cities = sp_get_cities($sp_states);
				}

				foreach ($sp_cities as $sp_city) {
					/*
					 * new post data array
					 */
					$post_title = $sp_title_prefix.''.$sp_city.''.$sp_title_postfix;
					$args = array(
					  'comment_status' => $post->comment_status,
					  'ping_status'    => $post->ping_status,
					  'post_author'    => $new_post_author,
					  'post_content'   => $post->post_content,
					  'post_excerpt'   => $post->post_excerpt,
					  /*'post_name'      => $post->post_name,*/
					  'post_parent'    => $post->post_parent,
					  'post_password'  => $post->post_password,
					  'post_status'    => 'draft',
					  'post_title'     => $post_title,
					  'post_type'      => $post->post_type,
					  'to_ping'        => $post->to_ping,
					  'menu_order'     => $post->menu_order
					);
					
					$new_post_id = wp_insert_post($args);
					
					/*
					 * get all current post terms ad set them to the new post draft
					 */
					$taxonomies = get_object_taxonomies($post->post_type); // returns array of taxonomy names for post type, ex array("category", "post_tag");
					foreach ($taxonomies as $taxonomy) {
						$post_terms = wp_get_object_terms($post_id, $taxonomy, array('fields' => 'slugs'));
						wp_set_object_terms($new_post_id, $post_terms, $taxonomy, false);
					}
					
					/*
					 * duplicate all post meta just in two SQL queries
					 */
					$post_meta_infos = $wpdb->get_results("SELECT meta_key, meta_value FROM $wpdb->postmeta WHERE post_id=$post_id");
					if (count($post_meta_infos)!=0) {
						$sql_query = "INSERT INTO $wpdb->postmeta (post_id, meta_key, meta_value) ";
						foreach ($post_meta_infos as $meta_info) {
							$meta_key = $meta_info->meta_key;
							if( $meta_key == '_wp_old_slug' ) continue;
							$meta_value = addslashes($meta_info->meta_value);
							$sql_query_sel[]= "SELECT $new_post_id, '$meta_key', '$meta_value'";
						}
						$sql_query.= implode(" UNION ALL ", $sql_query_sel);
						$wpdb->query($sql_query);
					}
					
				}
				echo '<div class="updated notice"><p>'.__('SEO Pages created successfully!', 'sp_seo_page_creator').' <a href="'.admin_url('edit.php?post_type=page').'">'.__('View Pages', 'sp_seo_page_creator').'</a>.</p></div>';
			}
			else {
				echo '<div class="error notice">'.__('Page creation failed, could not find original page: '.$post_id, 'sp_seo_page_creator').'</div>';
			}
		}
	}
	
	echo '<div class="wrap">';
		echo '<h1>'.__('CityBoost Settings', 'sp_seo_page_creator').'</h1>';
		
		$sp_password = $_GET['sp_password'] ?: '';
		if ($sp_password != 'cityboost') {
			echo '<div style="margin-top: 10px;">';
			echo '<form method="get" action="" id="sp_form">';
			echo '<input type="hidden" name="page" value="sp_seo_page_creator">';
			echo '<input type="password" name="sp_password" placeholder="Enter Password"> <input type="submit" value="'.__('Submit', 'sp_seo_page_creator').'" class="button button-primary" id="submit" name="submit" />';
			echo '</form>';
			echo '</div>';
			
			return;
		}
				
		echo '<h2 style="margin-bottom: 0;">'.__('Instructions: ', 'sp_seo_page_creator').'</h2><h4>'.__('Create a page to copy, add any meta data including SEO, canonical, etc, using Yoast or any SEO plugin, and it will be copied to the new pages with the title: &lt;First Keyword&gt; &lt;City(ies)&gt; &lt;Last Keyword&gt;', 'sp_seo_page_creator').'</h4>';
		echo '<div style="margin-top: 10px;">';
			echo '<form method="post" action="" id="sp_form">';
				echo '<input type="hidden" name="sp_submit">';
				echo '<table class="form-table">';
					echo '<tr>';
						echo '<th scope="row"><label for="sp_page_to_copy">'.__('Select A Page to Copy', 'sp_seo_page_creator').'</label></th>';
						echo '<td><select name="sp_page_to_copy" id="sp_page_to_copy" autocomplete="off" style="width:25rem;">';
						$sp_pages = get_pages();
						foreach ($sp_pages as $sp_page) {
							echo '<option value="'.$sp_page->ID.'">'.$sp_page->post_title.'</option>';
						}
						echo '</select><p class="description">'.__('Use [SP_PAGE_TITLE] shortcode in the content to have it replaced by the page title automatically.', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<th scope="row"><label>'.__('Select An Option', 'sp_seo_page_creator').'</label></th>';
						echo '<td><fieldset><label><input class="sp_option" type="radio" name="sp_option" value="Cities" autocomplete="off" /> All Cities (The cities will become the titles for the new pages)</label><br/><label><input class="sp_option" type="radio" name="sp_option" value="States" autocomplete="off" /> All Cities in Selected States</label><br/><label><input class="sp_option" type="radio" name="sp_option" value="State_Cities" autocomplete="off" /> Individual Cities in One State</label><br/><label><input class="sp_option" type="radio" name="sp_option" value="Manually_Cities" autocomplete="off" /> Add Cities Manually (comma separated)</label></fieldset></td>';
					echo '</tr>';

					echo '<tr class="sp_states_row" style="display: none;">';
						echo '<th scope="row"><label for="sp_states">'.__('Select States', 'sp_seo_page_creator').'</label></th>';
						echo '<td><select name="sp_states[]" id="sp_states" class="select2" autocomplete="off" multiple="multiple" style="width:25rem;"></select><p class="description">'.__('The cities in the selected states will become the titles for the new pages.', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';
					echo '<tr class="sp_state_row" style="display: none;">';
						echo '<th scope="row"><label for="sp_state">'.__('Select A State', 'sp_seo_page_creator').'</label></th>';
						echo '<td><select name="sp_state" id="sp_state" class="select2" autocomplete="off" style="width:25rem;"><option></option></select></td>';
					echo '</tr>';
					echo '<tr class="sp_cities_row" style="display: none;">';
						echo '<th scope="row"><label for="sp_cities">'.__('Select Cities', 'sp_seo_page_creator').'</label></th>';
						echo '<td><select name="sp_cities[]" id="sp_cities" class="select2" autocomplete="off" multiple="multiple" style="width:25rem;"></select><p class="description">'.__('The selected cities will become the titles for the new pages.', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';

					echo '<tr class="sp_add_cities_row" style="display: none;">';
						echo '<th scope="row"><label for="sp_manually_cities">'.__('Add Cities (comma separated)', 'sp_seo_page_creator').'</label></th>';
						echo '<td><input type="text" name="sp_manually_cities" id="sp_manually_cities" class="" autocomplete="off" style="width:25rem;"><p class="description">'.__('The selected cities will become the titles for the new pages.', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';

					echo '<tr>';
						echo '<th scope="row"><label for="sp_title_prefix">'.__('First Keyword', 'sp_seo_page_creator').'</label></th>';
						echo '<td><input type="text" class="regular-text" value="" id="sp_title_prefix" name="sp_title_prefix" /><p class="description">'.__('This will show up at the beginning of the titles for the new page(s).', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';
					echo '<tr>';
						echo '<th scope="row"><label for="sp_title_postfix">'.__('Last Keyword', 'sp_seo_page_creator').'</label></th>';
						echo '<td><input type="text" class="regular-text" value="" id="sp_title_postfix" name="sp_title_postfix" /><p class="description">'.__('This will show up at the end of the titles for the new page(s).', 'sp_seo_page_creator').'</p></td>';
					echo '</tr>';
				echo '</table>';
				echo '<p class="submit"><input type="submit" value="'.__('Create Pages', 'sp_seo_page_creator').'" class="button button-primary" id="submit" name="submit" /></p>';
			echo '</form>';
		echo '</div>';
	echo '</div>';
}

// replace page title
add_shortcode('SP_PAGE_TITLE', 'SP_PAGE_TITLE');
function SP_PAGE_TITLE() {
	return get_the_title();
}

add_filter('the_content', 'sp_page_title_content');
function sp_page_title_content($content) {
	if (is_singular()) {
		$content = str_replace('`{`SP_PAGE_TITLE`}`', get_the_title(), $content);
	}
	
	return $content;
}