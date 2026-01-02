(function($) {
	$(document).ready(function() {
		
		$('#sp_form').submit(function(){
			$(this).find('input[type=submit]').prop('disabled', true);
		});
		
		$('.sp_option').change(function() {
			if (this.value == 'Cities') {
				$('.sp_states_row').hide();
				$('.sp_state_row').hide();
				$('.sp_cities_row').hide();
				$('.sp_add_cities_row').hide();
			}
			if (this.value == 'States') {
				$('.sp_states_row').show();
				$('.sp_state_row').hide();
				$('.sp_cities_row').hide();
				$('.sp_add_cities_row').hide();
			}
			if (this.value == 'State_Cities') 
			{
				$('.sp_states_row').hide();
				$('.sp_state_row').show();
				$('.sp_cities_row').show();
				$('.sp_add_cities_row').hide();
			}

			if (this.value == 'Manually_Cities') 
			{
 			    $('.sp_states_row').hide();
 				$('.sp_state_row').hide();
				$('.sp_cities_row').hide();
				$('.sp_add_cities_row').show();
			}

		});
		
    	$("#sp_page_to_copy").select2();
		
		$('#sp_states').select2({
			placeholder: "Select States",
			data: JSON.parse(sp_states_json.data)
		});
		
		$('#sp_state').select2({
			placeholder: "Select A State",
			allowClear: true,
			data: JSON.parse(sp_states_json.data)
		});
		
		$('#sp_state').change(function() {
			$('.sp_cities_row').hide();
			var data = {
				'action': 'sp_get_cities',
				'state': $(this).val(),
				'ajax': 1
			};
			$.post(ajax_object.ajax_url, data, function(response) {
				if (response) {
					$('#sp_cities').empty().select2({
						placeholder: "Select Cities",
						data: JSON.parse(response)
					});
					$('.sp_cities_row').show();
				}
			});
		});
		
		$('#sp_cities').select2({
			placeholder: "Select Cities",
			data: JSON.parse(sp_cities_json.data)
		});
				
	});
})(jQuery);


