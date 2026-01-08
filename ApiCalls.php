<?php

$rcmail = rcmail::get_instance();
$user = $rcmail->user;
$storage = $rcmail->get_storage();

$email_user = '';
$email_domain = '';
$email_name = '';

if (isset($this->data['user']) && filter_var($this->data['user'], FILTER_VALIDATE_EMAIL)) {
	$email_user = $this->data['user'];
	$email_parts = explode('@', $email_user);
	$email_domain = array_pop($email_parts);
	$email_name = substr($email_user, 0, strrpos($email_user, '@'));
} else {
	throw new Exception('Invalid or missing email address in user data');
}

if (empty($email_user) || empty($email_domain) || empty($email_name)) {
	throw new Exception('Email address, domain, or name is empty. Cannot proceed with Plesk API calls.');
}

$email_password = isset($this->data['password']) ? $this->data['password'] : '';
if (empty($email_password)) {
	throw new Exception('Email password is missing. Cannot create Plesk session.');
}

$ip = $_SERVER["REMOTE_ADDR"];
$url = 'https://' . $_SERVER["SERVER_NAME"]/** . $_SERVER["REQUEST_URI"]**/;

$plesk_host = $rcmail->config->get('plesk_host');
$plesk_login = $rcmail->config->get('plesk_login');
$plesk_password = $rcmail->config->get('plesk_password');

if (empty($plesk_host) || empty($plesk_login) || empty($plesk_password)) {
	throw new Exception('Plesk configuration is incomplete. Please check plesk_host, plesk_login, and plesk_password settings.');
}

$plesk_client = new PleskApiClient($plesk_host);
$plesk_client->setCredentials($plesk_login, $plesk_password);

$plek_create_session = <<<EOF
<packet>
	<server>
		<create_session>
			<login>$email_user</login>
			<data>
				<user_ip>$ip</user_ip>
				<source_server>$url</source_server>
			</data>
		</create_session>
	</server>
</packet>
EOF;

$plesk_session_response_xml = $plesk_client->request($plek_create_session);
if ($plesk_session_response_xml === false || empty($plesk_session_response_xml)) {
	throw new Exception('Plesk API request failed: Empty or invalid response');
}
libxml_use_internal_errors(true);
$plesk_session_response = simplexml_load_string($plesk_session_response_xml);
if ($plesk_session_response === false) {
	$errors = libxml_get_errors();
	libxml_clear_errors();
	$error_msg = 'Plesk API response could not be parsed as XML';
	if (!empty($errors)) {
		$error_msg .= ': ' . $errors[0]->message;
	}
	$error_msg .= "\nResponse: " . substr($plesk_session_response_xml, 0, 500);
	throw new Exception($error_msg);
}
// Prüfe auf Fehler in der API-Antwort
if (isset($plesk_session_response->system->status) && (string)$plesk_session_response->system->status == 'error') {
	$error_code = isset($plesk_session_response->system->errcode) ? (string)$plesk_session_response->system->errcode : 'unknown';
	$error_text = isset($plesk_session_response->system->errtext) ? (string)$plesk_session_response->system->errtext : 'Unknown error';
	throw new Exception('Plesk API error: ' . $error_text . ' (Code: ' . $error_code . ')');
}
if (isset($plesk_session_response->server->create_session->result->status) && (string)$plesk_session_response->server->create_session->result->status == 'error') {
	$error_code = isset($plesk_session_response->server->create_session->result->errcode) ? (string)$plesk_session_response->server->create_session->result->errcode : 'unknown';
	$error_text = isset($plesk_session_response->server->create_session->result->errtext) ? (string)$plesk_session_response->server->create_session->result->errtext : 'Unknown error';
	
	// Spezifische Hilfe für häufige Fehler
	$help_text = '';
	if ($error_code == '1001' || stripos($error_text, 'password') !== false || stripos($error_text, 'username') !== false) {
		$help_text = ' Bitte stellen Sie sicher, dass für diesen E-Mail-Account in Plesk die Option "Can be used to log in to Plesk" aktiviert ist.';
	}
	
	throw new Exception('Plesk API session creation error: ' . $error_text . ' (Code: ' . $error_code . ').' . $help_text);
}
if (!isset($plesk_session_response->server->create_session->result->id)) {
	$response_debug = substr($plesk_session_response_xml, 0, 1000);
	throw new Exception('Plesk API response missing session ID. Response: ' . $response_debug);
}
$plesk_client_session = (string)$plesk_session_response->server->create_session->result->id;

$plek_domain = <<<EOF
<packet>
	<site>
		<get>
			<filter>
				<name>$email_domain</name>
			</filter>
			<dataset>
				<hosting/>
			</dataset>
		</get>
	</site>
</packet>
EOF;

$plesk_domain_response_xml = $plesk_client->request($plek_domain);
if ($plesk_domain_response_xml === false || empty($plesk_domain_response_xml)) {
	throw new Exception('Plesk API request failed: Empty or invalid response');
}
libxml_use_internal_errors(true);
$plesk_domain_response = simplexml_load_string($plesk_domain_response_xml);
if ($plesk_domain_response === false) {
	$errors = libxml_get_errors();
	libxml_clear_errors();
	$error_msg = 'Plesk API response could not be parsed as XML';
	if (!empty($errors)) {
		$error_msg .= ': ' . $errors[0]->message;
	}
	throw new Exception($error_msg);
}
// Prüfe auf Fehler in der API-Antwort
if (isset($plesk_domain_response->system->status) && (string)$plesk_domain_response->system->status == 'error') {
	$error_code = isset($plesk_domain_response->system->errcode) ? (string)$plesk_domain_response->system->errcode : 'unknown';
	$error_text = isset($plesk_domain_response->system->errtext) ? (string)$plesk_domain_response->system->errtext : 'Unknown error';
	throw new Exception('Plesk API error: ' . $error_text . ' (Code: ' . $error_code . ')');
}
if (isset($plesk_domain_response->site->get->result->status) && (string)$plesk_domain_response->site->get->result->status == 'error') {
	$error_code = isset($plesk_domain_response->site->get->result->errcode) ? (string)$plesk_domain_response->site->get->result->errcode : 'unknown';
	$error_text = isset($plesk_domain_response->site->get->result->errtext) ? (string)$plesk_domain_response->site->get->result->errtext : 'Unknown error';
	throw new Exception('Plesk API domain lookup error: ' . $error_text . ' (Code: ' . $error_code . ')');
}
if (!isset($plesk_domain_response->site->get->result->id)) {
	$response_debug = substr($plesk_domain_response_xml, 0, 1000);
	throw new Exception('Plesk API response missing domain ID. Response: ' . $response_debug);
}
$plesk_client_domain = (string)$plesk_domain_response->site->get->result->id;

$plek_email = <<<EOF
<packet>
	<mail>
		<get_info>
			<filter>
				<site-id>$plesk_client_domain</site-id>
				<name>$email_name</name>
			</filter>
			<mailbox/>
			<mailbox-usage/>
			<forwarding/>
			<aliases/>
			<autoresponder/>
		</get_info>
	</mail>
</packet>
EOF;

$plesk_email_response_xml = $plesk_client->request($plek_email);
if ($plesk_email_response_xml === false || empty($plesk_email_response_xml)) {
	throw new Exception('Plesk API request failed: Empty or invalid response');
}
libxml_use_internal_errors(true);
$plesk_email_response = simplexml_load_string($plesk_email_response_xml);
if ($plesk_email_response === false) {
	$errors = libxml_get_errors();
	libxml_clear_errors();
	$error_msg = 'Plesk API response could not be parsed as XML';
	if (!empty($errors)) {
		$error_msg .= ': ' . $errors[0]->message;
	}
	throw new Exception($error_msg);
}
// Prüfe auf Fehler in der API-Antwort
if (isset($plesk_email_response->system->status) && (string)$plesk_email_response->system->status == 'error') {
	$error_code = isset($plesk_email_response->system->errcode) ? (string)$plesk_email_response->system->errcode : 'unknown';
	$error_text = isset($plesk_email_response->system->errtext) ? (string)$plesk_email_response->system->errtext : 'Unknown error';
	throw new Exception('Plesk API error: ' . $error_text . ' (Code: ' . $error_code . ')');
}
if (isset($plesk_email_response->mail->get_info->result->status) && (string)$plesk_email_response->mail->get_info->result->status == 'error') {
	$error_code = isset($plesk_email_response->mail->get_info->result->errcode) ? (string)$plesk_email_response->mail->get_info->result->errcode : 'unknown';
	$error_text = isset($plesk_email_response->mail->get_info->result->errtext) ? (string)$plesk_email_response->mail->get_info->result->errtext : 'Unknown error';
	throw new Exception('Plesk API email lookup error: ' . $error_text . ' (Code: ' . $error_code . ')');
}
if (!isset($plesk_email_response->mail->get_info->result->mailname)) {
	$response_debug = substr($plesk_email_response_xml, 0, 1000);
	throw new Exception('Plesk API response missing email information. Response: ' . $response_debug);
}
$plesk_client_email = $plesk_email_response->mail->get_info->result->mailname;

$plek_email_update = <<<EOF
<packet>
	<mail>
		<update>
			<add>
				<filter>
					<site-id>$plesk_client_domain</site-id>
					<mailname>
						<name>$email_name</name>
						<alias></alias>
					</mailname>
				</filter>
			</add>
		</update>
	</mail>
</packet>
EOF;
