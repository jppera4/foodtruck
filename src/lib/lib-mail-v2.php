<?php

function sendAuthEmail(
    $smtpServer, $useSSL, $port, $timeout, $loginName, $password, $fromEmail, $fromName, $toList, $ccList, $bccList, $subject, $message, $showProtocol, $caFileName = NULL) {

    $toListAsArray = parseEmailList($toList);
    $ccListAsArray = ($ccList != NULL) ? parseEmailList($ccList) : NULL;
    $bccListAsArray = ($bccList != NULL) ? parseEmailList($bccList) : NULL;

    $newLine = "\r\n";

    if ($caFileName == NULL) {
        
        $contextOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
    } else {
        
        $contextOptions = array(
            'ssl' => array('verify_peer' => true, 'cafile' => $caFileName, 'CN_match' => $smtpServer)
        );
    }
    $logArray['contextOptions'] = $contextOptions;
    $context = stream_context_create($contextOptions);
    $flags = STREAM_CLIENT_CONNECT;
    $protocol = ($useSSL == 0) ? "" : "ssl://";

    $location = $protocol . "$smtpServer:$port";

    $smtpConnect = stream_socket_client($location, $errno, $errstr, $timeout, $flags, $context);
    $smtpResponseConnect = fgets($smtpConnect, 515);
    
    if (empty($smtpConnect)) {
        $logArray['status'] = "Failed to connect to $location ($errno, $errstr): $smtpResponseConnect";
        if ($showProtocol) { echo "<pre>\n"; print_r($logArray); echo "</pre>\n"; }
        return FALSE;
    }

    $aux = "Connected to $location. Response: $smtpResponseConnect";
    $logArray['connection'] = substr_replace($aux, "", -1);

    $helloCommand = 'EHLO';
    $host = gethostname();
    $logArray['helo'] = "$helloCommand $host";
    fputs($smtpConnect, $logArray['helo'] . $newLine);

    $regExpLastResponse = "/^([0-9]{3}\s)/";
    $regSupportsTLS = "/^([0-9]{3}\-STARTTLS)/";
    $regAuthType = "/^([0-9]{3}\-AUTH)/";

    $supportsTLS = FALSE;

    for ($id = 0;; ++$id) {
        $smtpResponseOptions = fgets($smtpConnect, 515);
        $logArray['heloResponse'][$id] = substr_replace($smtpResponseOptions, "", -1);
        if (preg_match($regAuthType, $smtpResponseOptions)) { $suportedAuthMethods = getAuthTypes($smtpResponseOptions); }
        if (preg_match($regSupportsTLS, $smtpResponseOptions)) { $supportsTLS = TRUE; }
        if (preg_match($regExpLastResponse, $smtpResponseOptions)) { break; }
    }

    // AUTH LOGIN 
    if (isset($suportedAuthMethods['LOGIN']) && $suportedAuthMethods['LOGIN'] === TRUE) {
        $logArray['AUTH'] = "AUTH LOGIN";
        fputs($smtpConnect, $logArray['AUTH'] . $newLine);

        $smtpResponseAuth = fgets($smtpConnect, 515);
        $logArray['authResponse'] = substr_replace($smtpResponseAuth, "", -1);

        $logArray['Username'] = $loginName;
        $logArray['UsernameEncoded'] = base64_encode($loginName);
        fputs($smtpConnect, $logArray['UsernameEncoded'] . $newLine);

        $smtpResponseUsername = fgets($smtpConnect, 515);
        $logArray['usernameResponse'] = substr_replace($smtpResponseUsername, "", -1);

        fputs($smtpConnect, base64_encode($password) . $newLine);
        $smtpResponsePassword = fgets($smtpConnect, 515);
        $logArray['passwordResponse'] = substr_replace($smtpResponsePassword, "", -1);
        
    
        if (strpos($smtpResponsePassword, '235') === false) {
            $logArray['ERRO_CRITICO'] = "Autenticação falhou! Verifica a tua password de App.";
            if ($showProtocol) { echo "<pre>\n"; print_r($logArray); echo "</pre>\n"; }
            return FALSE;
        }
    } else {
        if ($showProtocol) { echo "<pre>\n"; print_r($logArray); echo "</pre>\n"; }
        return FALSE;
    }

    //Email From
    fputs($smtpConnect, "MAIL FROM: <$fromEmail>" . $newLine);
    $smtpResponseFrom = fgets($smtpConnect, 515);
    $logArray['mailFromResponse'] = substr_replace($smtpResponseFrom, "", -1);

    // Email To
    $idx = 0;
    foreach ($toListAsArray as $contact) {
        $to = $contact['e-mail'];
        $mailTo = "RCPT TO: <$to>"; 
        fputs($smtpConnect, $mailTo . $newLine);
        $smtpResponseTo = fgets($smtpConnect, 515);
        $logArray['mailTo'][$idx]['response'] = substr_replace($smtpResponseTo, "", -1);
        ++$idx;
    }

    //Email DATA
    fputs($smtpConnect, "DATA" . $newLine);
    $smtpResponseData = fgets($smtpConnect, 515);
    $logArray['data']['response'] = substr_replace($smtpResponseData, "", -1);

    
    $headers = "MIME-Version: 1.0" . $newLine;
    $headers .= "Content-Type: text/plain; charset=UTF-8" . $newLine;
    $fromAsArray['display'] = $fromName;
    $fromAsArray['e-mail'] = $fromEmail;
    $headers .= encodeHeaderEmailList('From', array($fromAsArray));
    $headers .= encodeHeaderEmailList('To', $toListAsArray);
    $headers .= encodeHeaderEmailList('Reply-To', array($fromAsArray));
    
    $headers .= "Subject: =?UTF-8?Q?" . str_replace(" ", "_", quoted_printable_encode($subject)) . "?=" . $newLine;
    $headers .= $newLine . $message . $newLine;
    $headers .= "." . $newLine;

    fputs($smtpConnect, $headers);
    $smtpResponseHeaders = fgets($smtpConnect, 2048);
    $logArray['headers']['response'] = substr_replace($smtpResponseHeaders, "", -1);

    fputs($smtpConnect, "QUIT" . $newLine);
    $smtpResponseQuit = fgets($smtpConnect, 515);
    $logArray['quitresponse'] = substr_replace($smtpResponseQuit, "", -1);

    if ($showProtocol) {
        echo "<pre>\n";
        print_r($logArray);
        echo "</pre>\n";
    }

   
    if (strpos($smtpResponseHeaders, '250') !== false) {
        return TRUE;
    } else {
        return FALSE;
    }
}

function parseEmailList($emailListRaw) {
    $aux = explode(";", $emailListRaw);
    $emailList = array();
    foreach ($aux as $contact) {
        $pos = strpos($contact, "<");
        if ($pos === FALSE) {
            $emailList[] = array("e-mail" => trim($contact), "display" => trim($contact));
        } else {
            $emailList[] = array(
                "e-mail" => trim(substr($contact, $pos + 1, strlen($contact) - ($pos + 2))),
                "display" => trim(substr($contact, 0, $pos - 1)));
        }
    }
    return $emailList;
}

function encodeHeaderEmailList($headerName, $emailList, $srcEncoding = 'UTF-8', $dstEncoding = 'ISO-8859-1') {
    $newLine = "\r\n";
    $encodeStart = "=?" . $dstEncoding . "?Q?";
    $encodeEnd = "?=";
    $isFirstTo = TRUE;
    $headers = "$headerName: ";
    foreach ($emailList as $email) {
        if ($isFirstTo == FALSE) { $headers .= "; "; } else { $isFirstTo = FALSE; }
        $headers .= $encodeStart . iconv($srcEncoding, $dstEncoding . "//TRANSLIT", utf8_encode($email['display'])) . $encodeEnd . " <" . utf8_encode($email['e-mail']) . ">";
    }
    return $headers . $newLine;
}

function getAuthTypes($authProtocolsRaw) {
    $authProtocols = trim($authProtocolsRaw, " \n\r");
    $authTypesRaw = substr($authProtocols, strpos($authProtocols, " ") + 1);
    $authTypes = explode(" ", $authTypesRaw);
    $result = array();
    foreach ($authTypes as $currentAuthType) {
        switch (trim($currentAuthType)) {
            case 'PLAIN': $result['PLAIN'] = TRUE; break;
            case 'LOGIN': $result['LOGIN'] = TRUE; break;
            case 'CRAM-MD5': $result['CRAM-MD5'] = TRUE; break;
        }
    }
    return $result;
}
?>