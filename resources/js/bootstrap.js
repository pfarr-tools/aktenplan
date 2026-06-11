/*
 * Aktenplansuche
 *
 * @package aktenplan
 * @author Christoph Fischer <chris@toph.de>
 * @copyright (c) Christoph Fischer, https://christoph-fischer.de
 * @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
 * @link https://codeberg.org/pfarr.tools/aktenplan/
 * @version git: $Id$
 *
 * Aktenplan is based on the Laravel framework (https://laravel.com).
 * This file may contain code created by Laravel's scaffolding functions.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: window.EchoConfig.broadcaster,
    key: window.EchoConfig.key,
    cluster: window.EchoConfig.cluster,
    wsHost: window.EchoConfig.wsHost,
    wsPort: window.EchoConfig.wsPort,
    wssPort: window.EchoConfig.wssPort,
    forceTLS: window.EchoConfig.forceTLS,
    encrypted: window.EchoConfig.encrypted,
    enabledTransports: ['ws', 'wss'],
});
