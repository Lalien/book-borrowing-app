// Runs after `vite build`: creates dist/api as a link to Laravel's public folder.
//
// On the server (Linux/macOS) this is the equivalent of:
//   ln -s /var/www/html/api/public/ /var/www/html/dist/api
// The target is absolute and is not checked, since it may only exist on the server.
// Override it with API_LINK_TARGET if the app lives somewhere else.
//
// On Windows (local builds) /var/www/html does not exist, so a directory junction to
// this project's api/public is made instead; junctions need no admin rights.
import { existsSync, lstatSync, rmSync, symlinkSync } from 'node:fs'
import { dirname, join, relative, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const link = join(root, 'dist', 'api')

// Remove a stale link (or leftover folder) from a previous build.
// rmSync removes a link itself, never the folder it points to.
try {
  lstatSync(link)
  rmSync(link, { recursive: true, force: true })
} catch {}

let target
if (process.platform === 'win32') {
  target = join(root, 'api', 'public')
  if (!existsSync(target)) throw new Error(`Laravel public folder not found at ${target}`)
  symlinkSync(target, link, 'junction')
} else {
  target = process.env.API_LINK_TARGET ?? '/var/www/html/api/public/'
  symlinkSync(target, link, 'dir')
}

console.log(`Linked ${relative(root, link)} -> ${target}`)
