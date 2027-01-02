import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// The only real-time client (rule 1.5): it connects the first time a channel is heard.
const { VITE_REVERB_APP_KEY: key, VITE_REVERB_HOST: host, VITE_REVERB_PORT: port, VITE_REVERB_SCHEME: scheme } = import.meta.env

let echo = null

const connection = () => {
  echo ??= new Echo({
    broadcaster: 'reverb',
    Pusher,
    key,
    wsHost: host,
    wsPort: port || 80,
    wssPort: port || 443,
    forceTLS: (scheme || 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
  })
  return echo
}

// Without a key the app works as before, only without live changes.
export const listen = (channel, event, handler) => {
  if (!key) return
  connection().channel(channel).listen(`.${event}`, handler)
}

export const leave = (channel) => {
  echo?.leaveChannel(channel)
}
