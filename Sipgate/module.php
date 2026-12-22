<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class Sipgate extends IPSModuleStrict
{
    use Sipgate\StubsCommonLib;
    use SipgateLocalLib;

    public static $API_VERSION_CLASSIC = 0;
    public static $API_VERSION_NEO = 1;

    private $oauthIdentifer = 'sipgate';

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyInteger('api_version', self::$API_VERSION_CLASSIC);

        $this->RegisterPropertyInteger('UpdateDataInterval', 24);

        $this->RegisterPresentationProperty();

        $this->RegisterAttributeString('ApiRefreshToken', '');

        $this->SetBuffer('ApiAccessToken', '');

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->RegisterTimer('UpdateData', 0, 'IPS_RequestAction(' . $this->InstanceID . ', "UpdateData", "");');

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function Destroy(): void
    {
        if (IPS_InstanceExists($this->InstanceID) == false) {
            $this->CommonCleanupOAuth();
        }
        parent::Destroy();
    }

    public function Migrate(string $JSONData): string
    {
        parent::Migrate($JSONData);

        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return '';
        }
        $changed = $this->MigratePresentationProperty($data);
        return $changed ? $this->MigrateEncode($data) : '';
    }

    public function MessageSink(int $tstamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($tstamp, $senderID, $message, $data);

        if ($message == IPS_KERNELMESSAGE && $data[0] == KR_READY) {
            $this->CommonRegisterOAuth($this->oauthIdentifer);
            $module_disable = $this->ReadPropertyBoolean('module_disable');
            if ($module_disable == false) {
                $this->SetUpdateInterval();
            }
        }
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        // Variablenprofile nur ohne Darstellungen anlegen; vorhandene bleiben erhalten
        if ($this->UsePresentation() == false) {
            $this->InstallVarProfiles(false);
        }

        $this->MaintainReferences();

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $vpos = 1;
        $this->CommonMaintainVariable('Credit', $this->Translate('credit'), VARIABLETYPE_FLOAT, 'Sipgate.Currency', $vpos++, true);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        if ($this->GetConnectUrl() == false) {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_NOSYMCONCONNECT);
            return;
        }

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->CommonRegisterOAuth($this->oauthIdentifer);
        }

        $refresh_token = $this->ReadAttributeString('ApiRefreshToken');
        if ($refresh_token == '') {
            $this->MaintainTimer('UpdateData', 0);
            $this->MaintainStatus(self::$IS_NOLOGIN);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->CommonRegisterOAuth($this->oauthIdentifer);
            $this->SetUpdateInterval();
        }
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Sipgate Basic');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = [
            'type'    => 'Label',
            'caption' => $this->GetConnectStatusText(),
        ];

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'caption' => 'Sipgate Login',
            'items'   => [
                [
                    'type'    => 'Label',
                    'caption' => 'Push "Login at Sipgate" in the action part of this configuration form.'
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'At the webpage from Sipgate log in with your Sipgate username and password.'
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'If the connection to IP-Symcon was successfull you get the message: "Sipgate successfully connected!". Close the browser window.'
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'Return to this configuration form.'
                ],
            ],
        ];

        $formElements[] = [
            'type'    => 'Select',
            'name'    => 'api_version',
            'options' => [
                [
                    'caption' => 'Classic',
                    'value'   => self::$API_VERSION_CLASSIC,
                ],
                [
                    'caption' => 'Neo',
                    'value'   => self::$API_VERSION_NEO,
                ],
            ],
            'caption' => 'API version',
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'caption' => 'Call settings',
            'items'   => [
                [
                    'type'    => 'NumberSpinner',
                    'name'    => 'UpdateDataInterval',
                    'minimum' => 0,
                    'suffix'  => 'Hours',
                    'caption' => 'Update interval',
                ],
            ],
        ];

        $formElements[] = $this->GetPresentationFormItem();

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Update data',
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "UpdateData", "");',
        ];
        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Test account',
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestAccount", "");',
        ];
        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Login at Sipgate',
            'onClick' => 'echo "' . $this->Login() . '";',
        ];

        $formActions[] = [
            'type'     => 'ExpansionPanel',
            'caption'  => 'Expert area',
            'expanded' => false,
            'items'    => [
                $this->GetInstallVarProfilesFormItem(),
                [
                    'type'    => 'Button',
                    'caption' => 'Clear token',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ClearToken", "");',
                ],
                $this->GetInformationFormItem(),
            ]
        ];

        $formActions[] = [
            'type'     => 'ExpansionPanel',
            'caption'  => 'Test area',
            'expanded' => false,
            'items'    => [
                [
                    'type' => 'TestCenter',
                ],
                [
                    'type' => 'Label',
                ],
                [
                    'type'    => 'Label',
                    'caption' => ''
                ],
                [
                    'type'  => 'RowLayout',
                    'items' => [
                        [
                            'type'    => 'ValidationTextBox',
                            'name'    => 'telno',
                            'caption' => 'telno'
                        ],
                        [
                            'type'    => 'ValidationTextBox',
                            'name'    => 'msg',
                            'caption' => 'msg'
                        ],
                        [
                            'type'    => 'Button',
                            'caption' => 'Test SMS',
                            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestSMS", json_encode(["telno" => $telno, "msg" => $msg]));',
                        ],
                    ],
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Show Call-History',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ShowHistory", "");',
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Show current Calls',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ShowCallList", "");',
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Show current Forwardings',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ShowForwardings", "");',
                ],
                [
                    'type'  => 'RowLayout',
                    'items' => [
                        [
                            'type'    => 'ValidationTextBox',
                            'name'    => 'destination',
                            'caption' => 'destination'
                        ],
                        [
                            'type'    => 'NumberSpinner',
                            'name'    => 'timeout',
                            'caption' => 'timeout'
                        ],
                        [
                            'type'    => 'CheckBox',
                            'name'    => 'active',
                            'caption' => 'active'
                        ],
                        [
                            'type'    => 'Button',
                            'caption' => 'Test Forwarding',
                            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestForwarding", json_encode(["destination" => $destination, "timeout" => $timeout, "active" => $active]));',
                        ],
                    ],
                ],
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        return $formActions;
    }

    private function Login()
    {
        $url = 'https://oauth.ipmagic.de/authorize/' . $this->oauthIdentifer . '?username=' . urlencode(IPS_GetLicensee());
        $this->SendDebug(__FUNCTION__, 'url=' . $url, 0);
        return $url;
    }

    protected function ProcessOAuthData(): void
    {
        $oldStatus = $this->GetStatus();

        $code = (string) ($_GET['code'] ?? '');
        if ($code == '') {
            $this->SendDebug(__FUNCTION__, 'code missing, _GET=' . $this->MaskSecrets($_GET, [], ['code']), 0);
            $this->OAuthFailed('code missing', $oldStatus);
            return;
        }
        $refresh_token = $this->GetApiRefreshToken($code);
        if ($refresh_token === false) {
            $this->SendDebug(__FUNCTION__, 'got no refresh_token', 0);
            $this->OAuthFailed('got no token', $oldStatus);
            return;
        }
        $this->SendDebug(__FUNCTION__, $this->MaskSecrets('refresh_token=' . $refresh_token, [$refresh_token]), 0);
        $this->WriteAttributeString('ApiRefreshToken', $refresh_token);
        if ($this->GetStatus() == self::$IS_NOLOGIN) {
            $this->MaintainStatus(IS_ACTIVE);
            $module_disable = $this->ReadPropertyBoolean('module_disable');
            if ($module_disable == false) {
                $this->SetUpdateInterval();
            }
        }
    }

    // ein fehlgeschlagener Login (fehlender oder ungültiger Code) verwirft eine bestehende Anmeldung nicht
    private function OAuthFailed(string $reason, int $oldStatus): void
    {
        if ($this->ReadAttributeString('ApiRefreshToken') == '') {
            $this->SendDebug(__FUNCTION__, 'login via Symcon Connect failed (' . $reason . ')', 0);
            $this->SetBuffer('ApiAccessToken', '');
            $this->MaintainStatus(self::$IS_NOLOGIN);
        } else {
            $this->SendDebug(__FUNCTION__, 'login via Symcon Connect failed (' . $reason . '), keep existing login', 0);
            $this->MaintainStatus($oldStatus);
        }
    }

    protected function Call4ApiAccessToken($content)
    {
        $url = 'https://oauth.ipmagic.de/access_token/' . $this->oauthIdentifer;
        $this->SendDebug(__FUNCTION__, 'url=' . $url, 0);
        $this->SendDebug(__FUNCTION__, '    content=' . $this->MaskSecrets($content, [], ['code']), 0);

        $statuscode = 0;
        $err = '';
        $jdata = false;

        $time_start = microtime(true);
        $options = [
            'http' => [
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($content)
            ]
        ];
        $context = stream_context_create($options);
        $cdata = @file_get_contents($url, false, $context);
        $duration = round(microtime(true) - $time_start, 2);
        $httpcode = 0;
        if ($cdata == false) {
            $this->LogMessage('file_get_contents() failed: url=' . $url . ', context=' . print_r($context, true), KL_WARNING);
            $this->SendDebug(__FUNCTION__, 'file_get_contents() failed: url=' . $url . ', context=' . print_r($context, true), 0);
        } else {
            if (IPS_GetKernelVersion() >= 8.5) {
                $http_response_header = http_get_last_response_headers();
            }
            if (isset($http_response_header[0]) && preg_match('/HTTP\/[0-9\.]+\s+([0-9]*)/', $http_response_header[0], $r)) {
                $httpcode = $r[1];
            } else {
                $this->LogMessage('missing http_response_header (url=' . $url . ')', KL_WARNING);
                $this->SendDebug(__FUNCTION__, 'missing http_response_header, cdata=' . $this->MaskSecrets($cdata), 0);
            }
        }
        $this->SendDebug(__FUNCTION__, ' => httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);
        $this->SendDebug(__FUNCTION__, '    cdata=' . $this->MaskSecrets($cdata), 0);

        if ($httpcode != 200) {
            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        } elseif ($cdata == '') {
            $statuscode = self::$IS_NODATA;
            $err = 'no data';
        } else {
            $jdata = @json_decode((string) $cdata, true);
            if ($jdata == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            } elseif (isset($jdata['refresh_token']) == false || isset($jdata['access_token']) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }
        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, '    statuscode=' . $statuscode . ', err=' . $err, 0);
            $this->MaintainStatus($statuscode);
            return false;
        }
        return $jdata;
    }

    private function GetApiAccessToken($access_token = '', $expiration = 0)
    {
        if ($access_token == '' && $expiration == 0) {
            $data = $this->GetBuffer('ApiAccessToken');
            if ($data != '') {
                $jtoken = @json_decode((string) $data, true);
                if ($jtoken == false) {
                    $jtoken = [];
                }
                $access_token = $jtoken['access_token'] ?? '';
                $expiration = $jtoken['expiration'] ?? 0;
                if ($expiration < time()) {
                    $this->SendDebug(__FUNCTION__, 'access_token expired', 0);
                    $access_token = '';
                }
                if ($access_token != '') {
                    $this->SendDebug(__FUNCTION__, $this->MaskSecrets('access_token=' . $access_token, [$access_token]) . ', valid until ' . date('d.m.y H:i:s', $expiration), 0);
                    return $access_token;
                }
            } else {
                $this->SendDebug(__FUNCTION__, 'no saved access_token', 0);
            }
            $refresh_token = $this->ReadAttributeString('ApiRefreshToken');
            $this->SendDebug(__FUNCTION__, $this->MaskSecrets('refresh_token=' . $refresh_token, [$refresh_token]), 0);
            if ($refresh_token == '') {
                $this->SendDebug(__FUNCTION__, 'has no refresh_token', 0);
                $this->WriteAttributeString('ApiRefreshToken', '');
                $this->SetBuffer('ApiAccessToken', '');
                $this->MaintainStatus(self::$IS_NOLOGIN);
                return false;
            }
            $jdata = $this->Call4ApiAccessToken(['refresh_token' => $refresh_token]);
            if ($jdata == false) {
                // Status wurde bereits in Call4ApiAccessToken() gesetzt (wiederholbarer Fehler),
                // das Refresh-Token bleibt erhalten => kein IS_NOLOGIN
                $this->SendDebug(__FUNCTION__, 'got no access_token', 0);
                $this->SetBuffer('ApiAccessToken', '');
                return false;
            }
            $access_token = $jdata['access_token'];
            $expiration = time() + (int) ($jdata['expires_in'] ?? 0);
            if (isset($jdata['refresh_token'])) {
                $refresh_token = $jdata['refresh_token'];
                $this->SendDebug(__FUNCTION__, 'new ' . $this->MaskSecrets('refresh_token=' . $refresh_token, [$refresh_token]), 0);
                $this->WriteAttributeString('ApiRefreshToken', $refresh_token);
            }
        }
        $this->SendDebug(__FUNCTION__, 'new ' . $this->MaskSecrets('access_token=' . $access_token, [$access_token]) . ', valid until ' . date('d.m.y H:i:s', $expiration), 0);
        $jtoken = [
            'access_token' => $access_token,
            'expiration'   => $expiration,
        ];
        $this->SetBuffer('ApiAccessToken', json_encode($jtoken));
        return $access_token;
    }

    private function GetApiRefreshToken($code)
    {
        $this->SendDebug(__FUNCTION__, $this->MaskSecrets('code=' . $code, [$code], ['code']), 0);
        $jdata = $this->Call4ApiAccessToken(['code' => $code]);
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'got no token', 0);
            return false;
        }
        $this->SendDebug(__FUNCTION__, 'jdata=' . $this->MaskSecrets($jdata), 0);
        $access_token = $jdata['access_token'];
        $expiration = time() + (int) ($jdata['expires_in'] ?? 0);
        $refresh_token = $jdata['refresh_token'];
        $this->GetApiAccessToken($access_token, $expiration);
        return $refresh_token;
    }

    private function ClearToken(): void
    {
        $this->WriteAttributeString('ApiRefreshToken', '');
        $this->SetBuffer('ApiAccessToken', '');
        $this->MaintainStatus(self::$IS_NOLOGIN);
    }

    private function SetUpdateInterval(): void
    {
        $hour = $this->ReadPropertyInteger('UpdateDataInterval');
        $msec = $hour > 0 ? $hour * 1000 * 60 * 60 : 0;
        $this->MaintainTimer('UpdateData', $msec);
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }

        switch ($ident) {
            case 'UpdateData':
                $this->UpdateData();
                break;
            case 'TestAccount':
                $this->TestAccount();
                break;
            case 'ClearToken':
                $this->ClearToken();
                break;
            case 'TestSMS':
                $this->TestSMS($value);
                break;
            case 'ShowHistory':
                $this->ShowHistory();
                break;
            case 'ShowCallList':
                $this->ShowCallList();
                break;
            case 'ShowForwardings':
                $this->ShowForwardings();
                break;
            case 'TestForwarding':
                $this->TestForwarding($value);
                break;
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }

    private function UpdateData(): void
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            if ($this->GetStatus() == self::$IS_NOLOGIN) {
                $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => pause', 0);
                $this->MaintainTimer('UpdateData', 0);
            } else {
                $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            }
            return;
        }

        $this->SendDebug(__FUNCTION__, '', 0);

        $cdata = $this->do_ApiCall('/balance', '', true, 'GET');
        if ($cdata == '') {
            $this->SendDebug(__FUNCTION__, 'invalid balance-data', 0);
            return;
        }

        $jdata = @json_decode((string) $cdata, true);
        $this->SendDebug(__FUNCTION__, 'jdata=' . print_r($jdata, true), 0);
        if ($jdata == false || isset($jdata['amount']) == false) {
            $this->SendDebug(__FUNCTION__, 'invalid balance-data', 0);
            return;
        }

        $amount = floatval($jdata['amount']) / 10000;

        $this->SetValue('Credit', $amount);
        $this->SendDebug(__FUNCTION__, 'set variable "Credit" to ' . $amount, 0);

        $this->MaintainStatus(IS_ACTIVE);
        $this->SetUpdateInterval();
    }

    // API-Abfrage für die Test-/Anzeigefunktionen
    // liefert die dekodierten Daten oder false (die Fehlermeldung wurde dann bereits angezeigt)
    private function GetApiDataForPopup(string $endpoint, string $errtext): false|array
    {
        $cdata = $this->do_ApiCall($endpoint, '', true, 'GET');
        if ($this->GetStatus() != IS_ACTIVE) {
            $msg = $this->Translate($this->GetStatusText()) . PHP_EOL;
            $this->PopupMessage($msg);
            return false;
        }
        $jdata = @json_decode((string) $cdata, true);
        $this->SendDebug(__FUNCTION__, 'endpoint=' . $endpoint . ', jdata=' . print_r($jdata, true), 0);
        if (is_array($jdata) == false) {
            $msg = $this->Translate($errtext);
            $this->PopupMessage($msg);
            return false;
        }
        return $jdata;
    }

    private function TestAccount(): void
    {
        $jdata = $this->GetApiDataForPopup('/account', 'invalid account-data');
        if ($jdata === false) {
            return;
        }
        $company = $this->GetArrayElem($jdata, 'company', '');

        $jdata = $this->GetApiDataForPopup('/balance', 'invalid balance-data');
        if ($jdata === false) {
            return;
        }
        $amount = floatval($this->GetArrayElem($jdata, 'amount', 0)) / 10000;
        $currency = $this->GetArrayElem($jdata, 'currency', '');

        $jdata = $this->GetApiDataForPopup('/authorization/userinfo', 'invalid account-data');
        if ($jdata === false) {
            return;
        }
        $userid = $this->GetArrayElem($jdata, 'userId', '');
        $masterSipId = $this->GetArrayElem($jdata, 'masterSipId', '');

        $jdata = $this->GetApiDataForPopup('/users', 'invalid account-data');
        if ($jdata === false) {
            return;
        }
        $items = (array) $this->GetArrayElem($jdata, 'items', []);
        $item = (array) ($items[0] ?? []);
        $firstname = $this->GetArrayElem($item, 'firstname', '');
        $lastname = $this->GetArrayElem($item, 'lastname', '');

        $msg = $this->Translate('valid account-data') . PHP_EOL;

        if ($company != '') {
            $msg .= '  ' . $this->Translate('company') . '=' . $company . PHP_EOL;
        }

        $msg .= '  ' . $this->Translate('credit') . '=' . sprintf('%.02f', $amount) . ' ' . $currency . PHP_EOL;
        $msg .= PHP_EOL;

        $msg .= '  ' . $this->Translate('user-id') . '=' . $userid . PHP_EOL;
        $msg .= '  ' . $this->Translate('sip-id') . '=' . $masterSipId . PHP_EOL;
        $msg .= '  ' . $this->Translate('name') . '=' . $firstname . ' ' . $lastname . PHP_EOL;

        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version == self::$API_VERSION_CLASSIC) {
            $endpoint = '/w0/phonelines';
        } else {
            $endpoint = '/channels';
        }
        $jdata = $this->GetApiDataForPopup($endpoint, 'invalid account-data');
        if ($jdata === false) {
            return;
        }

        $msg .= PHP_EOL;
        $msg .= $this->Translate('phonelines') . PHP_EOL;
        $items = (array) $this->GetArrayElem($jdata, 'items', []);
        foreach ($items as $item) {
            $this->SendDebug(__FUNCTION__, 'item=' . print_r($item, true), 0);
            $item = (array) $item;
            $msg .= '  ';
            $msg .= $this->Translate('phone-id') . '=' . $this->GetArrayElem($item, 'id', '');
            $msg .= ', ';
            if ($api_version == self::$API_VERSION_CLASSIC) {
                $msg .= $this->Translate('alias') . '=' . $this->GetArrayElem($item, 'alias', '');
            } else {
                $msg .= $this->Translate('name') . '=' . $this->GetArrayElem($item, 'name', '');
            }
            $msg .= PHP_EOL;
        }

        $jdata = $this->GetApiDataForPopup('/w0/devices', 'invalid account-data');
        if ($jdata === false) {
            return;
        }

        $msg .= PHP_EOL;
        $msg .= $this->Translate('devices') . PHP_EOL;
        $items = (array) $this->GetArrayElem($jdata, 'items', []);
        foreach ($items as $item) {
            $this->SendDebug(__FUNCTION__, 'item=' . print_r($item, true), 0);
            $item = (array) $item;
            $msg .= '  ';
            $msg .= $this->Translate('device-id') . '=' . $this->GetArrayElem($item, 'id', '');
            $msg .= ', ';
            $msg .= $this->Translate('alias') . '=' . $this->GetArrayElem($item, 'alias', '');
            $msg .= PHP_EOL;
        }

        $this->PopupMessage($msg);
    }

    private function toE164(string $telno, string $countryCode = '49'): string|false
    {
        $telno = trim($telno);
        $hasPlus = str_starts_with($telno, '+');

        // alles außer Ziffern entfernen
        $digits = preg_replace('/\D+/', '', $telno);

        if ($digits === '') {
            return false;
        }

        if ($hasPlus) {
            // bereits international: +49...
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);            // 0049... -> 49...
        } elseif (str_starts_with($digits, '0')) {
            $digits = $countryCode . substr($digits, 1); // 0171... -> 49171...
        } else {
            return false; // mehrdeutig
        }

        // E.164: max. 15 Ziffern
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return false;
        }

        return '+' . $digits;
    }

    public function InitiateCall(string $telno)
    {
        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version == self::$API_VERSION_CLASSIC) {
            $telno = preg_replace('<^\\+>', '00', $telno);
            $telno = preg_replace('<\\D+>', '', $telno);
            $postdata = [
                'deviceId' => 'e0',
                'caller'   => 'e0',
                'callee'   => $telno,
                'callerId' => ''
            ];
            $endpoint = '/sessions/calls';
        } else {
            $telno = $this->toE164($telno);
            if ($telno === false) {
                return false;
            }
            $postdata = [
                'deviceId'     => 'e0',
                'targetNumber' => $telno,
            ];
            $endpoint = '/calls';
        }
        $cdata = $this->do_ApiCall($endpoint, $postdata, true);
        // Classic: 200 mit {sessionId}, Neo: 200 => jede erfolgreiche Antwort gilt als Erfolg
        return $cdata != '' ? true : false;
    }

    public function SendSMS(string $telno, string $msg)
    {
        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version == self::$API_VERSION_CLASSIC) {
            $telno = preg_replace('<^\\+>', '00', $telno);
            $telno = preg_replace('<\\D+>', '', $telno);
        } else {
            $telno = $this->toE164($telno);
            if ($telno === false) {
                return false;
            }
        }
        $postdata = [
            'smsId'     => 's0',
            'recipient' => $telno,
            'message'   => mb_substr($msg, 0, 160)
        ];
        $cdata = $this->do_ApiCall('/sessions/sms', $postdata, true);
        if ($cdata == '') {
            return false;
        }
        $jdata = @json_decode((string) $cdata, true);
        $status = $this->GetArrayElem($jdata, 'status', 'fail');
        return $status == 'ok' ? true : false;
    }

    private function TestSMS($params): void
    {
        $jparams = @json_decode((string) $params, true);
        if ($jparams == false) {
            $jparams = [];
        }
        $telno = (string) ($jparams['telno'] ?? '');
        if ($telno == '') {
            $msg = $this->Translate('missing telno');
            $this->PopupMessage($msg);
            return;
        }
        $msg = (string) ($jparams['msg'] ?? '');
        if ($msg == '') {
            $msg = 'Test-SMS';
        }

        $ok = $this->SendSMS($telno, $msg);
        $msg = $this->Translate('result of test') . ': ' . ($ok ? $this->Translate('success') : $this->Translate('failure'));
        $this->PopupMessage($msg);
    }

    public function GetHistory()
    {
        $cdata = $this->do_ApiCall('/history', '', true, 'GET');
        return $cdata;
    }

    private function ShowHistory(): void
    {
        $cdata = $this->GetHistory();
        if ($cdata == '') {
            $msg = $this->Translate('no history');
            $this->PopupMessage($msg);
            return;
        }
        $jdata = @json_decode((string) $cdata, true);

        $msg = $this->Translate('call-history') . ":\n";
        $items = (array) $this->GetArrayElem($jdata, 'items', []);
        foreach ($items as $item) {
            $this->SendDebug(__FUNCTION__, 'item=' . print_r($item, true), 0);
            $item = (array) $item;

            $created = strtotime((string) $this->GetArrayElem($item, 'created', ''));
            $direction = $this->GetArrayElem($item, 'direction', '');
            $source = $this->GetArrayElem($item, 'source', '');
            $target = $this->GetArrayElem($item, 'target', '');

            $msg .= '  ';
            $msg .= $created !== false ? date('d.m. H:i', $created) : '-';
            $msg .= '  ';
            $msg .= $this->Translate('direction') . '=' . $direction;
            $msg .= ', ';
            $msg .= $this->Translate('source') . '=' . $source;
            $msg .= ', ';
            $msg .= $this->Translate('target') . '=' . $target;

            $type = $this->GetArrayElem($item, 'type', '');
            switch ($type) {
                case 'CALL':
                    $duration = $this->GetArrayElem($item, 'duration', 0);
                    $msg .= ', ';
                    $msg .= $this->Translate('duration') . '=' . $duration;
                    break;
                case 'SMS':
                    $smsContent = $this->GetArrayElem($item, 'smsContent', '');
                    $msg .= ', ';
                    $msg .= $this->Translate('message') . '=' . $smsContent;
                    break;
            }
            $msg .= PHP_EOL;
        }

        $this->PopupMessage($msg);
    }

    public function GetCallList()
    {
        $cdata = $this->do_ApiCall('/calls', '', true, 'GET');
        return $cdata;
    }

    private function ShowCallList(): void
    {
        $cdata = $this->GetCallList();
        if ($cdata == '') {
            $msg = $this->Translate('no current calls');
            $this->PopupMessage($msg);
            return;
        }
        $jdata = @json_decode((string) $cdata, true);

        $msg = $this->Translate('current calls') . ":\n";
        $data = (array) $this->GetArrayElem($jdata, 'data', []);
        foreach ($data as $dat) {
            $this->SendDebug(__FUNCTION__, 'dat=' . print_r($dat, true), 0);
            $dat = (array) $dat;

            $direction = $this->GetArrayElem($dat, 'direction', '');
            $muted = (bool) $this->GetArrayElem($dat, 'muted', false);
            $recording = (bool) $this->GetArrayElem($dat, 'recording', false);
            $hold = (bool) $this->GetArrayElem($dat, 'hold', false);

            $msg .= '  ';
            $msg .= $this->Translate('muted') . '=' . $this->bool2str($muted);
            $msg .= ', ';
            $msg .= $this->Translate('recording') . '=' . $this->bool2str($recording);
            $msg .= ', ';
            $msg .= $this->Translate('hold') . '=' . $this->bool2str($hold);

            $participants = $this->GetArrayElem($dat, 'participants', '');
            $this->SendDebug(__FUNCTION__, 'participants=' . print_r($participants, true), 0);

            $msg .= PHP_EOL;
        }

        $this->PopupMessage($msg);
    }

    private function do_ApiCall($cmd_url, $postdata = '', $isJson = true, $customrequest = '')
    {
        $access_token = $this->GetApiAccessToken();
        if ($access_token == '') {
            return false;
        }

        $header = [];
        $header[] = 'Accept: application/json';

        if ($postdata != '') {
            $header[] = 'Content-Type: application/json';
            $header[] = 'Content-Length: ' . strlen(json_encode($postdata));
        } elseif ($customrequest == '') {
            $header[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $header[] = 'Authorization: Bearer ' . $access_token;

        $cdata = $this->do_HttpRequest($cmd_url, $header, $postdata, $isJson, $customrequest);
        if ($cdata != '') {
            $this->SendDebug(__FUNCTION__, 'cdata=' . print_r($cdata, true), 0);
            $this->MaintainStatus(IS_ACTIVE);
        }

        return $cdata;
    }

    private function do_HttpRequest($cmd_url, $header = '', $postdata = '', $isJson = true, $customrequest = ''): false|string
    {
        $base_url = 'https://api.sipgate.com/v2';

        $url = $base_url . $cmd_url;

        if ($customrequest != '') {
            $req = $customrequest;
        } elseif ($postdata != '') {
            $req = 'post';
        } else {
            $req = 'get';
        }
        //$req = $customrequest != '' ? $customrequest : $postdata != '' ? 'post' : 'get';
        $this->SendDebug(__FUNCTION__, 'cmd_url=' . $cmd_url . ', customrequest=' . $customrequest . ', req=' . $req, 0);

        $this->SendDebug(__FUNCTION__, 'http-' . $req . ': url=' . $url, 0);
        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        if ($header != '') {
            $this->SendDebug(__FUNCTION__, '    header=' . $this->MaskSecrets($header), 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        }
        if ($postdata != '') {
            $this->SendDebug(__FUNCTION__, '    postdata=' . json_encode($postdata), 0);
            if ($customrequest == '') {
                curl_setopt($ch, CURLOPT_POST, true);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
        }
        if ($customrequest != '') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $customrequest);
        }
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);
        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);
        $this->SendDebug(__FUNCTION__, ' => response=' . $response, 0);

        $statuscode = 0;
        $err = '';
        $data = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);
            $this->SendDebug(__FUNCTION__, ' => head=' . $head, 0);
            $this->SendDebug(__FUNCTION__, ' => body=' . $body, 0);

            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode == 204) {
                $data = json_encode(['status' => 'ok']);
            } elseif ($httpcode != 200) {
                if ($body == 'This endpoint requires a sipgate Classic PBX Account') {
                    $statuscode = self::$IS_APIVERSION;
                    $err = 'wrong API version';
                } else {
                    $statuscode = self::$IS_HTTPERROR;
                    $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
                }
            }
        }

        if ($statuscode == 0 && $httpcode != 204) {
            if ($body == '') {
                if ($postdata != '') {
                    // schreibender Aufruf (POST/PUT) mit 200 ohne Inhalt => erfolgreich
                    $data = json_encode(['status' => 'ok']);
                } else {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'no data';
                }
            } elseif ($isJson) {
                $jbody = @json_decode((string) $body, true);
                if (is_array($jbody) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'malformed response';
                } else {
                    $data = $body;
                }
            } else {
                $data = $body;
            }
        }

        if ($statuscode) {
            $this->LogMessage('url=' . $url . ' => statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err, 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        return $data;
    }

    public function GetForwardings(string $deviceId = 'p0')
    {
        // Umleitungen gibt es in der API nur für Classic
        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version != self::$API_VERSION_CLASSIC) {
            $this->SendDebug(__FUNCTION__, 'forwardings are not available with API version Neo', 0);
            return false;
        }
        $cdata = $this->do_ApiCall('/w0/phonelines/' . $deviceId . '/forwardings', '', true, 'GET');
        $this->SendDebug(__FUNCTION__, 'cdata=' . print_r($cdata, true), 0);

        return $cdata;
    }

    private function ShowForwardings(): void
    {
        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version != self::$API_VERSION_CLASSIC) {
            $msg = $this->Translate('Forwardings are not available with API version Neo');
            $this->PopupMessage($msg);
            return;
        }
        $cdata = $this->do_ApiCall('/w0/phonelines', '', true, 'GET');
        if ($cdata == '') {
            $msg = $this->Translate($this->GetStatusText()) . PHP_EOL;
            $this->PopupMessage($msg);
            return;
        }
        $jdata = @json_decode((string) $cdata, true);
        $this->SendDebug(__FUNCTION__, 'jdata=' . print_r($jdata, true), 0);

        $msg = $this->Translate('current forwardings') . ":\n";

        $phones = (array) $this->GetArrayElem($jdata, 'items', []);
        foreach ($phones as $phone) {
            $this->SendDebug(__FUNCTION__, 'phone=' . print_r($phone, true), 0);
            $phone = (array) $phone;
            $id = (string) $this->GetArrayElem($phone, 'id', '');
            if ($id == '') {
                continue;
            }

            $msg .= '  ';
            $msg .= $this->Translate('phoneline') . '=' . $id;
            $msg .= ', ';
            $msg .= $this->Translate('alias') . '=' . $this->GetArrayElem($phone, 'alias', '');
            $msg .= PHP_EOL;

            $cdata = $this->GetForwardings($id);
            $jfwd = @json_decode((string) $cdata, true);
            $this->SendDebug(__FUNCTION__, 'jfwd=' . print_r($jfwd, true), 0);

            $forwards = (array) $this->GetArrayElem($jfwd, 'items', []);
            foreach ($forwards as $forward) {
                $this->SendDebug(__FUNCTION__, 'forward=' . print_r($forward, true), 0);
                $forward = (array) $forward;

                $alias = $this->GetArrayElem($forward, 'alias', '');
                $destination = $this->GetArrayElem($forward, 'destination', '');
                $timeout = $this->GetArrayElem($forward, 'timeout', '');
                $active = (bool) $this->GetArrayElem($forward, 'active', false);

                $msg .= '    ';
                if ($active) {
                    $msg .= $this->Translate('destination') . '=' . $destination;
                    $msg .= ', ';
                    $msg .= $this->Translate('alias') . '=' . $alias;
                    $msg .= ', ';
                    $msg .= $this->Translate('timeout') . '=' . $timeout;
                }
                $msg .= PHP_EOL;
            }
        }

        $this->PopupMessage($msg);
    }

    public function SetForwarding(string $destination, int $timeout, bool $active, string $deviceId = 'p0')
    {
        // Umleitungen gibt es in der API nur für Classic
        $api_version = $this->ReadPropertyInteger('api_version');
        if ($api_version != self::$API_VERSION_CLASSIC) {
            $this->SendDebug(__FUNCTION__, 'forwardings are not available with API version Neo', 0);
            return false;
        }
        $postdata = [
            'forwardings' => [
                [
                    'destination' => $destination,
                    'timeout'     => $timeout,
                    'active'      => $active
                ]
            ]
        ];
        $cdata = $this->do_ApiCall('/w0/phonelines/' . $deviceId . '/forwardings', $postdata, true, 'PUT');
        // laut API-Spec 200 mit Inhalt; jede erfolgreiche Antwort (200/204) gilt als Erfolg
        return $cdata != '' ? true : false;
    }

    private function TestForwarding($params): void
    {
        $jparams = @json_decode((string) $params, true);
        if ($jparams == false) {
            $jparams = [];
        }
        $destination = (string) ($jparams['destination'] ?? '');
        if ($destination == '') {
            $msg = $this->Translate('missing destination');
            $this->PopupMessage($msg);
            return;
        }
        $timeout = (int) ($jparams['timeout'] ?? 0);
        $active = (bool) ($jparams['active'] ?? false);

        $ok = $this->SetForwarding($destination, $timeout, $active);
        $msg = $this->Translate('result of test') . ': ' . ($ok ? $this->Translate('success') : $this->Translate('failure'));
        $this->PopupMessage($msg);
    }
}
