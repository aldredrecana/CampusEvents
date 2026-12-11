import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

import QRCode from 'qrcode';
import { Html5Qrcode, Html5QrcodeScanner } from 'html5-qrcode';

window.QRCode = QRCode;
window.Html5QrcodeScanner = Html5QrcodeScanner;
window.Html5Qrcode = Html5Qrcode;

import * as CampusQr from './campus-qr';

window.CampusQr = CampusQr;

import './photo-resize';
