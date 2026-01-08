<?php

/**
 *
 * Plesk
 *
 **/

include_once __dir__ . '/PleskApiClient.php';

class plesk extends rcube_plugin
{
	public $task = 'settings';
	public $data = [];

	function init()
	{
		$this->register_action('plugin.plesk-autoreply', [$this, 'plesk_autoreply']);
		$this->register_action('plugin.plesk-fowarding', [$this, 'plesk_fowarding']);
		$this->register_action('plugin.plesk-aliases', [$this, 'plesk_aliases']);
		$this->add_hook('settings_actions', [$this, 'settings_actions']);
		$this->add_hook('storage_init', [$this, 'storage_init_hook']);
		$this->load_config();
		$this->add_texts('localization/');
		$this->include_stylesheet($this->local_skin_path() .'/plesk.css');
	}

	function settings_actions($args)
	{

		$args['actions'][] = [
			'action' => 'plugin.plesk-autoreply',
			'class'  => 'plesk-autoreply',
			'label'  => 'plesk_autoreply',
			'domain' => 'plesk',
			'title'  => 'plesk_autoreply',
		];

		$args['actions'][] = [
			'action' => 'plugin.plesk-fowarding',
			'class'  => 'plesk-fowarding',
			'label'  => 'plesk_fowarding',
			'domain' => 'plesk',
			'title'  => 'plesk_fowarding',
		];

		$args['actions'][] = [
			'action' => 'plugin.plesk-aliases',
			'class'  => 'plesk-aliases',
			'label'  => 'plesk_aliases',
			'domain' => 'plesk',
			'title'  => 'plesk_aliases',
		];

		return $args;
	}

	function plesk_autoreply()
	{
		$this->register_handler('plugin.body', [$this, 'autoreply_html']);
		$rcmail = rcmail::get_instance();
		$rcmail->output->set_pagetitle($this->gettext('plesk_autoreply'));
		$rcmail->output->send('plugin');
	}

	function plesk_fowarding()
	{
		$this->register_handler('plugin.body', [$this, 'fowarding_html']);
		$rcmail = rcmail::get_instance();
		$rcmail->output->set_pagetitle($this->gettext('plesk_fowarding'));
		$rcmail->output->send('plugin');
	}

	function plesk_aliases()
	{
		$this->register_handler('plugin.body', [$this, 'aliases_html']);
		$rcmail = rcmail::get_instance();
		$rcmail->output->set_pagetitle($this->gettext('plesk_aliases'));
		$rcmail->output->send('plugin');
	}

	function storage_init_hook($args)
	{
		$this->data['user'] = $args['user'];
		$this->data['password'] = $args['password'];
	}

	function autoreply_html()
	{
		$rcmail = rcmail::get_instance();
		try {
			include_once __dir__ . '/ApiCalls.php';
		} catch (Exception $e) {
			$rcmail->output->show_message('Plesk API Error: ' . htmlspecialchars($e->getMessage()), 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		if (!isset($plesk_client_email)) {
			$rcmail->output->show_message('Plesk API Error: Email information not available', 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		$autoreply_checked = '';
		if (isset($plesk_client_email->autoresponder->enabled) && $plesk_client_email->autoresponder->enabled == 'true') {
			$autoreply_checked = 'checked';
		}

		$autoreply_enddate = null;
		if (isset($plesk_client_email->autoresponder->end_date) && $plesk_client_email->autoresponder->end_date) {
			$autoreply_enddate = date_create($plesk_client_email->autoresponder->end_date);
		}

		$charset = '';
		if (isset($plesk_client_email->autoresponder->charset)) {
			$charset = $plesk_client_email->autoresponder->charset;
		}

		$autoreply_switch_attrs = ['type' => 'checkbox', 'name' => 'autoreply_switch', 'id' => 'autoreply_switch', 'class' => 'form-check-input'];
		if ($autoreply_checked) {
			$autoreply_switch_attrs['checked'] = 'checked';
		}
		$autoreply_switch = new html_inputfield($autoreply_switch_attrs);
		$out = '';
		$autoreply_subject = new html_inputfield(['type' => 'text', 'name' => 'autoreply_subject', 'id' => 'autoreply_subject', 'placeholder' => 'Re: <request_subject>', 'value' => 'Re: <request_subject>', 'class' => 'form-control']);
		$autoreply_content_type = new html_select(['name' => 'autoreply_content_type', 'id' => 'autoreply_content_type', 'class' => 'form-control']);
		$autoreply_charset = new html_select(['name' => 'autoreply_content_type', 'id' => 'autoreply_content_type', 'class' => 'form-control']);
		$autoreply_message = new html_textarea(['name' => 'autoreply_message', 'id' => 'autoreply_message', 'class' => 'form-control', 'rows' => 10]);
		$autoreply_forward = new html_inputfield(['type' => 'text', 'name' => 'autoreply_forward', 'id' => 'autoreply_forward', 'class' => 'form-control']);
		$autoreply_end_date = new html_inputfield(['type' => 'text', 'name' => 'autoreply_end_date', 'id' => 'autoreply_end_date', 'class' => 'datepicker form-control']);
		// ====>>> temporarily code, to be deleted //
		$email_id = isset($plesk_client_email->id) ? $plesk_client_email->id : '';
		$edit_button = new html_button(['type' => 'button', 'onclick' => 'window.open("https://' . $plesk_host . ':8443/enterprise/rsession_init.php?PLESKSESSID=' . $plesk_client_session . '&success_redirect_url=https://' . $plesk_host . ':8443/smb/email-address/edit/id/' . $email_id . '/", "_blank")', 'id' => 'edit_buttom', 'class' => 'btn btn-primary edit']);
		// <<<=== //

		$autoreply = isset($plesk_client_email->autoresponder->content_type) ? $plesk_client_email->autoresponder->content_type : '';
		$autoreply_content_type->add($this->gettext('autoreply_text_plain'), 'text/plain');
		$autoreply_content_type->add($this->gettext('autoreply_text_html'), 'text/html');

		$autoreply_charset->add($this->gettext('autoreply_charset_utf8'), 'UTF8');

		$table = new html_table(['cols' => 2, 'class' => 'plesk propform']);

		$table->add('title', html::label('autoreply_switch', $this->gettext('autoreply_switch')));
		$table->add('', $autoreply_switch->show(isset($plesk_client_email->autoresponder->enabled) ? $plesk_client_email->autoresponder->enabled : ''));

		$table->add('title', html::label('auto_subject', $this->gettext('autoreply_subject')));
		$table->add('', $autoreply_subject->show(isset($plesk_client_email->autoresponder->subject) ? $plesk_client_email->autoresponder->subject : ''));

		$table->add('title', html::label('autoreply_content_type', $this->gettext('autoreply_content_type')));
		$table->add('', $autoreply_content_type->show($autoreply));

		$table->add('title', html::label('autoreply_charset', $this->gettext('autoreply_charset')));
		$table->add('', $autoreply_charset->show($charset));

		$table->add('title', html::label('autoreply_message', $this->gettext('autoreply_message')));
		$table->add('', $autoreply_message->show(isset($plesk_client_email->autoresponder->text) ? $plesk_client_email->autoresponder->text : ''));

		$table->add('title', html::label('autoreply_forward', $this->gettext('autoreply_forward')));
		$table->add('', $autoreply_forward->show(isset($plesk_client_email->autoresponder->forward) ? $plesk_client_email->autoresponder->forward : ''));

		$table->add('title', html::label('autoreply_end_date', $this->gettext('autoreply_end_date')));
		$end_date_value = ($autoreply_enddate !== null) ? date_format($autoreply_enddate, "d F Y") : '';
		$table->add('', $autoreply_end_date->show($end_date_value));

		$table->add('title', html::label('autoreply_attachment', $this->gettext('autoreply_attachment')));
		$attachment_name = (isset($plesk_client_email->autoresponder->attachment->{'file-name'}) ? $plesk_client_email->autoresponder->attachment->{'file-name'} : '');
		$table->add('', $attachment_name);

		$table->add(['colspan' => 2], html::div(['class' => 'formbuttons'], $edit_button->show($this->gettext('email_settings'))));

		$out .= html::tag('fieldset', '', html::tag('legend', null, $this->gettext('plesk_autoreply') . ' ::: ' . $this->data['user']) . $table->show());

		return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], $out));
	}

	function fowarding_html()
	{
		$rcmail = rcmail::get_instance();
		try {
			include_once __dir__ . '/ApiCalls.php';
		} catch (Exception $e) {
			$rcmail->output->show_message('Plesk API Error: ' . htmlspecialchars($e->getMessage()), 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		if (!isset($plesk_client_email)) {
			$rcmail->output->show_message('Plesk API Error: Email information not available', 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		$forwarding_enabled = '';
		if (isset($plesk_client_email->forwarding->enabled) && $plesk_client_email->forwarding->enabled == 'true') {
			$forwarding_enabled = 'checked';
		}

		$forwarding_switch_attrs = ['type' => 'checkbox', 'name' => 'forwarding_switch', 'id' => 'forwarding_switch', 'class' => 'form-check-input'];
		if ($forwarding_enabled) {
			$forwarding_switch_attrs['checked'] = 'checked';
		}
		$forwarding_switch = new html_inputfield($forwarding_switch_attrs);
		$forwarding_address = new html_inputfield(['type' => 'text', 'name' => 'forwarding_address', 'id' => 'forwarding_address', 'class' => 'form-control']);
		$forwarding_active = new html_inputfield(['type' => 'text', 'name' => 'forwarding_active', 'id' => 'forwarding_active', 'class' => 'form-control']);
		// ====>>> temporarily code, to be deleted //
		$email_id = isset($plesk_client_email->id) ? $plesk_client_email->id : '';
		$edit_button = new html_button(['type' => 'button', 'onclick' => 'window.open("https://' . $plesk_host . ':8443/enterprise/rsession_init.php?PLESKSESSID=' . $plesk_client_session . '&success_redirect_url=https://' . $plesk_host . ':8443/smb/email-address/edit/id/' . $email_id . '/", "_blank")', 'id' => 'edit_buttom', 'class' => 'btn btn-primary edit']);
		// <<<=== //

		$table = new html_table(['cols' => 2, 'class' => 'plesk propform']);

		$table->add('title', html::label('forwarding_switch', $this->gettext('forwarding_switch')));
		$forwarding_enabled_value = isset($plesk_client_email->forwarding->enabled) ? $plesk_client_email->forwarding->enabled : '';
		$table->add('', $forwarding_switch->show($forwarding_enabled_value));

		if (isset($plesk_client_email->forwarding->address)) {
			$forwarding_addresses = is_array($plesk_client_email->forwarding->address) ? $plesk_client_email->forwarding->address : [$plesk_client_email->forwarding->address];
			for ($i = 0; $i < count($forwarding_addresses); $i++)  {
				$table->add('title', html::label('fowarding_message', $this->gettext('fowarding_message')));
				$table->add('row input-group', $forwarding_active->show($forwarding_addresses[$i]) . html::span('input-group-append', html::tag('a', ['class' => 'input-group-text icon delete'], html::span('inner', $this->gettext('delete')))));
			}
		}

		$table->add('title', html::label('add_forwarding', $this->gettext('add_forwarding')));
		$table->add('row input-group', $forwarding_address->show() . html::span('input-group-append', html::tag('a', ['class' => 'input-group-text icon delete disabled'], html::span('inner', $this->gettext('delete')))));

		$table->add(['colspan' => 2], html::div(['class' => 'formbuttons'], $edit_button->show($this->gettext('email_settings'))));

		$out = '';
		$out .= html::tag('fieldset', '', html::tag('legend', null, $this->gettext('plesk_fowarding')  . ' ::: ' . $this->data['user']) . $table->show());

		return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], $out));
	}

	function aliases_html()
	{
		$rcmail = rcmail::get_instance();
		try {
			include_once __dir__ . '/ApiCalls.php';
		} catch (Exception $e) {
			$rcmail->output->show_message('Plesk API Error: ' . htmlspecialchars($e->getMessage()), 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		if (!isset($plesk_client_email)) {
			$rcmail->output->show_message('Plesk API Error: Email information not available', 'error');
			return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], ''));
		}

		$alias_active = new html_inputfield(['type' => 'text', 'name' => 'alias_active', 'id' => 'alias_active', 'class' => 'form-control']);
		$alias_address = new html_inputfield(['type' => 'text', 'name' => 'alias_address', 'id' => 'alias_address', 'class' => 'form-control']);
		// ====>>> temporarily code, to be deleted //
		$email_id = isset($plesk_client_email->id) ? $plesk_client_email->id : '';
		$edit_button = new html_button(['type' => 'button', 'onclick' => 'window.open("https://' . $plesk_host . ':8443/enterprise/rsession_init.php?PLESKSESSID=' . $plesk_client_session . '&success_redirect_url=https://' . $plesk_host . ':8443/smb/email-address/edit/id/' . $email_id . '/", "_blank")', 'id' => 'edit_buttom', 'class' => 'btn btn-primary edit']);
		// <<<=== //

		$table = new html_table(['cols' => 2, 'class' => 'plesk propform']);

		if (isset($plesk_client_email->alias)) {
			$aliases = is_array($plesk_client_email->alias) ? $plesk_client_email->alias : [$plesk_client_email->alias];
			for ($i = 0; $i < count($aliases); $i++)  {
				$table->add('title', html::label('alias_address', $this->gettext('alias_address') . ' (' . $aliases[$i] . ')'));
				$table->add('row input-group', $alias_active->show($aliases[$i]) . html::span('input-group-append', html::span('input-group-text', '@' . (isset($email_domain) ? $email_domain : ''))) . html::span('input-group-append', html::tag('a', ['class' => 'input-group-text icon delete'], html::span('inner', $this->gettext('delete')))));
			}
		}

		$table->add('title', html::label('add_alias', $this->gettext('add_alias')));
		$table->add('row input-group', $alias_address->show() . html::span('input-group-append', html::span('input-group-text', '@' . (isset($email_domain) ? $email_domain : ''))) . html::span('input-group-append', html::tag('a', ['class' => 'input-group-text icon delete disabled'], html::span('inner', $this->gettext('delete')))));

		$table->add(['colspan' => 2], html::div(['class' => 'formbuttons'], $edit_button->show($this->gettext('email_settings'))));

		$out = '';
		$out .= html::tag('fieldset', '', html::tag('legend', null, $this->gettext('plesk_aliases')  . ' ::: ' . $this->data['user']) . $table->show());

		return html::div(['class' => 'box formcontent'], html::div(['class' => 'boxtitle']) . html::div(['class' => 'boxcontent'], $out));
	}
}
