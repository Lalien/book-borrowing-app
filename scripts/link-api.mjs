// Runs after `vite build`: creates dist/api as a link to the project's api/ folder.
// On Windows a directory junction is used, which needs no admin rights or Developer Mode.
import { existsSync, lstatSync, rmSync, symlinkSync } from 'node:fs'
import { dirname, join, relative, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const target = join(root, 'api')
const link = join(root, 'dist', 'api')

if (!existsSync(target)) throw new Error(`api folder not found at ${target}`)

// Remove any stale link (or leftover folder) from a previous build.
try {
  lstatSync(link)
  rmSync(link, { recursive: true, force: true })
} catch {}

if (process.platform === 'win32') {
  symlinkSync(target, link, 'junction') // junctions need an absolute target
} else {
  symlinkSync(relative(dirname(link), target), link, 'dir')
}

console.log(`Linked ${relative(root, link)} -> ${relative(root, target)}`)
