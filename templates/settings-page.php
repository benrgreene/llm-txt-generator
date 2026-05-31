<div class="wrap">
	<h1>LLM TXT Generator</h1>

	<?php settings_errors( 'llm_txt_messages' ); ?>

	<form method="POST" action="">
		<?php wp_nonce_field( LLM_Txt_Admin_Controller::SETTINGS_NONCE_NAME ); ?>
		<input type="hidden" name="llm_txt_save_settings" value="1" />

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="llm_txt_site_title">Site Title</label>
					</th>
					<td>
						<input
							type="text"
							id="llm_txt_site_title"
							name="llm_txt_site_title"
							class="regular-text"
							value="<?php echo esc_attr( get_option( LLM_Txt_Admin_Controller::OPTION_SITE_TITLE, '' ) ); ?>"
						/>
						<p class="description">The site title used in the generated llm.txt file.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="llm_txt_site_description">Site Description</label>
					</th>
					<td>
						<textarea
							id="llm_txt_site_description"
							name="llm_txt_site_description"
							class="large-text"
							rows="5"
						><?php echo esc_textarea( get_option( LLM_Txt_Admin_Controller::OPTION_SITE_DESCRIPTION, '' ) ); ?></textarea>
						<p class="description">A short description of the site for the generated llm.txt file.</p>
					</td>
				</tr>
			</tbody>
		</table>

		<h2>Sections</h2> 
		<p class="description">Each section becomes a <code>##</code> heading in the generated file, followed by its description and a bullet list of URLs.</p>

		<div id="llm-txt-sections"></div>
		<p>
			<button type="button" class="button" id="llm-txt-add-section">Add Section</button>
		</p>

		<input type="hidden" name="llm_txt_sections" id="llm-txt-sections-data" />

		<?php submit_button( 'Save Settings' ); ?>
	</form>

	<hr />
	<h2>Import from existing file</h2>
	<p class="description">
		Read the current <code>llms.txt</code> from the site root, load its contents into
		the settings above, and regenerate the file.
	</p>
	<form method="POST" action="">
		<?php wp_nonce_field( LLM_Txt_Admin_Controller::IMPORT_NONCE_NAME ); ?>
		<input type="hidden" name="llm_txt_import_file" value="1" />
		<?php submit_button( 'Import from llms.txt', 'secondary' ); ?>
	</form>

	<style>
		.llm-txt-section {
			border: 1px solid #c3c4c7;
			background: #fff;
			padding: 12px 16px;
			margin-bottom: 16px;
		}
		.llm-txt-section .llm-txt-field {
			margin-bottom: 10px;
		}
		.llm-txt-section label {
			display: block;
			font-weight: 600;
			margin-bottom: 4px;
		}
		.llm-txt-url-row {
			display: flex;
			gap: 6px;
			margin-bottom: 6px;
		}
		.llm-txt-url-row input {
			flex: 1;
		}
		.llm-txt-section-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
		}
	</style>

	<script>
		window.llmTxtSavedSections = <?php echo wp_json_encode( get_option( LLM_Txt_Admin_Controller::OPTION_SECTIONS, array() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;

		(function() {
			const sectionsEl = document.getElementById('llm-txt-sections');

			function addUrlInput(urlsEl, value) {
				// Tolerate the legacy plain-string shape and fresh empty rows.
				if ( typeof value === 'string' || ! value ) {
					value = { title: '', url: value || '' };
				}

				const row = document.createElement('div');
				row.className = 'llm-txt-url-row';

				const titleInput = document.createElement('input');
				titleInput.type = 'text';
				titleInput.className = 'regular-text llm-txt-url-title';
				titleInput.placeholder = 'Link title';
				titleInput.value = value.title || '';

				const input = document.createElement('input');
				input.type = 'text';
				input.className = 'regular-text llm-txt-url';
				input.placeholder = 'https://example.com/page';
				input.value = value.url || '';

				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'button';
				remove.textContent = '✕';
				remove.addEventListener('click', function() {
					row.parentNode.removeChild(row);
				});

				row.appendChild(titleInput);
				row.appendChild(input);
				row.appendChild(remove);
				urlsEl.appendChild(row);
			}

			function renderSection(data) {
				data = data || {};

				const section = document.createElement('div');
				section.className = 'llm-txt-section';

				const header = document.createElement('div');
				header.className = 'llm-txt-section-header';
				const heading = document.createElement('strong');
				heading.textContent = 'Section';
				const removeSection = document.createElement('button');
				removeSection.type = 'button';
				removeSection.className = 'button';
				removeSection.textContent = 'Remove section';
				removeSection.addEventListener('click', function() {
					section.parentNode.removeChild(section);
				});
				header.appendChild(heading);
				header.appendChild(removeSection);
				section.appendChild(header);

				// Title
				const titleField = document.createElement('div');
				titleField.className = 'llm-txt-field';
				const titleLabel = document.createElement('label');
				titleLabel.textContent = 'Title';
				const titleInput = document.createElement('input');
				titleInput.type = 'text';
				titleInput.className = 'regular-text llm-txt-title';
				titleInput.value = data.title || '';
				titleField.appendChild(titleLabel);
				titleField.appendChild(titleInput);
				section.appendChild(titleField);

				// Description
				const descField = document.createElement('div');
				descField.className = 'llm-txt-field';
				const descLabel = document.createElement('label');
				descLabel.textContent = 'Description';
				const descInput = document.createElement('textarea');
				descInput.className = 'large-text llm-txt-description';
				descInput.rows = 3;
				descInput.value = data.description || '';
				descField.appendChild(descLabel);
				descField.appendChild(descInput);
				section.appendChild(descField);

				// URLs
				const urlsField = document.createElement('div');
				urlsField.className = 'llm-txt-field';
				const urlsLabel = document.createElement('label');
				urlsLabel.textContent = 'URLs';
				const urlsEl = document.createElement('div');
				urlsEl.className = 'llm-txt-urls';
				urlsField.appendChild(urlsLabel);
				urlsField.appendChild(urlsEl);

				const urls = Array.isArray(data.urls) ? data.urls : [];
				if ( urls.length ) {
					urls.forEach(function(url) { addUrlInput(urlsEl, url); });
				} else {
					addUrlInput(urlsEl, '');
				}

				const addUrlBtn = document.createElement('button');
				addUrlBtn.type = 'button';
				addUrlBtn.className = 'button';
				addUrlBtn.textContent = 'Add URL';
				addUrlBtn.addEventListener('click', function() { addUrlInput(urlsEl, ''); });
				urlsField.appendChild(addUrlBtn);

				section.appendChild(urlsField);
				sectionsEl.appendChild(section);
			}

			// Add Section button
			document.getElementById('llm-txt-add-section').addEventListener('click', function() {
				renderSection({});
			});

			// Initial render: saved sections, or one empty section to start.
			if ( Array.isArray(window.llmTxtSavedSections) && window.llmTxtSavedSections.length ) {
				window.llmTxtSavedSections.forEach(function(s) { renderSection(s); });
			} else {
				renderSection({});
			}

			// Compile section data into the hidden field on submit.
			sectionsEl.closest('form').addEventListener('submit', function() {
				const sections = [];
				sectionsEl.querySelectorAll('.llm-txt-section').forEach(function(section) {
					const urls = [];
					section.querySelectorAll('.llm-txt-url-row').forEach(function(urlRow) {
						const urlVal = urlRow.querySelector('.llm-txt-url').value.trim();
						if ( ! urlVal ) { return; }
						urls.push({
							title: urlRow.querySelector('.llm-txt-url-title').value.trim(),
							url: urlVal
						});
					});
					sections.push({
						title: section.querySelector('.llm-txt-title').value,
						description: section.querySelector('.llm-txt-description').value,
						urls: urls
					});
				});
				document.getElementById('llm-txt-sections-data').value = JSON.stringify(sections);
			});
		})();
	</script>
</div>
