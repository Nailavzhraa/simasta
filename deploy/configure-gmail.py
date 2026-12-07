#!/usr/bin/env python3
"""Configure the existing SIMASTA server; prompt privately, never change databases."""
import argparse
import getpass
import os
from pathlib import Path
import re
import smtplib
import ssl
import subprocess
import sys

APP = Path('/var/www/simasta.bpskotabatu.com')
SENDER = 'kaitourae@gmail.com'


def replace_env(text, values):
    for key, value in values.items():
        pattern = rf'(?m)^{re.escape(key)}=[^\r\n]*'
        line = f'{key}={value}'
        if re.search(pattern, text):
            text = re.sub(pattern, lambda _: line, text)
        else:
            text = text.rstrip('\r\n') + '\n' + line + '\n'
    return text


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--test-to', help='Optional mailbox to receive a test email')
    args = parser.parse_args()
    if os.name != 'posix' or os.geteuid() != 0:
        sys.exit('Run on the deployment server using sudo python3.')
    if not sys.stdin.isatty():
        sys.exit('Use an interactive terminal for the private App Password prompt.')
    env_file = APP / '.env'
    php = APP / 'runtime/usr/bin/php8.4'
    if not env_file.is_file() or not php.is_file():
        sys.exit('Expected SIMASTA deployment not found; no configuration changed.')
    password = ''.join(getpass.getpass('App Password Gmail (input hidden): ').split())
    if not re.fullmatch(r'[A-Za-z]{16}', password):
        sys.exit('Expected the 16-character Gmail App Password. No configuration changed.')
    try:
        with smtplib.SMTP_SSL('smtp.gmail.com', 465, timeout=15, context=ssl.create_default_context()) as smtp:
            smtp.login(SENDER, password)
    except (OSError, smtplib.SMTPException):
        sys.exit('Gmail connection/authentication failed. Check App Password, 2-Step Verification and outbound TCP 465. No configuration changed.')

    before = env_file.read_text()
    after = replace_env(before, {
        'MAIL_MAILER': 'smtp', 'MAIL_SCHEME': 'smtps', 'MAIL_URL': 'null',
        'MAIL_HOST': 'smtp.gmail.com', 'MAIL_PORT': '465',
        'MAIL_USERNAME': SENDER, 'MAIL_PASSWORD': password,
        'MAIL_FROM_ADDRESS': SENDER, 'MAIL_FROM_NAME': '"SIMASTA - BPS Kota Batu"',
    })
    # Write into the existing file to retain root:simasta ownership and mode.
    env_file.write_text(after)
    artisan = ['runuser', '-u', 'simasta', '--', 'env', 'PHP_INI_SCAN_DIR=',
               str(php), '-c', '/etc/simasta/php.ini', str(APP / 'artisan')]
    try:
        subprocess.run(artisan + ['config:cache'], cwd=APP, check=True, capture_output=True)
    except subprocess.CalledProcessError:
        env_file.write_text(before)
        subprocess.run(artisan + ['config:cache'], cwd=APP, capture_output=True)
        sys.exit('Configuration cache failed; previous .env restored. Inspect server configuration privately.')
    print('Gmail SMTP authenticated. SIMASTA production mail configuration and cache updated.')

    if args.test_to:
        # Use Laravel itself so the test covers the production mail configuration.
        import json
        code = r'''<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$recipient = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
try {
    Illuminate\Support\Facades\Mail::raw('Pengiriman email SIMASTA melalui Gmail sudah aktif. Ini email uji, bukan kode OTP.', function ($message) use ($recipient) {
        $message->to($recipient)->subject('Uji Email SIMASTA');
    });
} catch (Throwable $e) { exit(1); }
'''
        result = subprocess.run(
            ['runuser', '-u', 'simasta', '--', 'env', 'PHP_INI_SCAN_DIR=', str(php),
             '-c', '/etc/simasta/php.ini', '-r', code.removeprefix('<?php\n')],
            input=json.dumps(args.test_to), text=True, cwd=APP, capture_output=True,
        )
        if result.returncode:
            sys.exit('Laravel test email failed. Gmail settings remain configured; inspect server mail/TLS configuration.')
        print('Laravel test email accepted by SMTP. Check the recipient inbox/spam to confirm delivery.')


if __name__ == '__main__':
    main()
