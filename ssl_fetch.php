<?php
function get_ssl_info($domain) {
    $result = ['domain' => $domain, 'error' => null];

    try {
        $context = stream_context_create(["ssl"=>["capture_peer_cert"=>true]]);
        $client = @stream_socket_client("ssl://$domain:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $context);
        if (!$client) {
            $result['error'] = "$errstr ($errno)";
            return $result;
        }

        $cert = stream_context_get_params($client)['options']['ssl']['peer_certificate'];
        $cert_info = openssl_x509_parse($cert);

        if (!$cert_info) {
            $result['error'] = "Failed to parse SSL certificate.";
            return $result;
        }

        $issued = date_create("@".$cert_info['validFrom_time_t']);
        $expires = date_create("@".$cert_info['validTo_time_t']);
        $days_left = (new DateTime())->diff($expires)->format("%r%a");

        $total_days = date_diff($issued, $expires)->days;
        $progress = round(($days_left / $total_days) * 100);

        $status_color = 'green';
        if ($days_left <= 10) $status_color = 'red';
        elseif ($days_left <= 30) $status_color = 'yellow';

        $alt_names = [];
        if (isset($cert_info['extensions']['subjectAltName'])) {
            $alt_names_str = $cert_info['extensions']['subjectAltName'];
            $alt_names_parts = explode(', ', $alt_names_str);
            foreach ($alt_names_parts as $part) {
                if (strpos($part, 'DNS:') === 0) {
                    $alt_names[] = substr($part, 4);
                }
            }
        }

        $result['issue_date'] = $issued->format('Y-m-d');
        $result['expires'] = $expires->format('Y-m-d');
        $result['days_left'] = $days_left;
        $result['progress'] = $progress;
        $result['status_color'] = $status_color;
        $result['common_name'] = $cert_info['subject']['CN'];
        $result['alt_names'] = $alt_names;
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
    }
    return $result;
}

if (isset($_GET['domain'])) {
    header('Content-Type: application/json');
    echo json_encode(get_ssl_info($_GET['domain']));
}
