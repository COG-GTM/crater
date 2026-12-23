import fs from 'fs'
import path from 'path'
import { defineConfig, Plugin } from 'vite'
import vue from '@vitejs/plugin-vue'

function laravelHotFile(): Plugin {
    const hotFile = path.resolve(__dirname, 'public/hot')
    const cleanup = () => {
        if (fs.existsSync(hotFile)) {
            fs.rmSync(hotFile)
        }
    }

    return {
        name: 'laravel-hot-file',
        buildStart() {
            cleanup()
        },
        configureServer(server) {
            server.httpServer?.once('listening', () => {
                const address = server.httpServer?.address()
                if (address && typeof address === 'object') {
                    const isWildcard = address.address === '::' || address.address === '0.0.0.0'
                    const rawHost = isWildcard ? 'localhost' : address.address
                    const host = rawHost.includes(':') ? `[${rawHost}]` : rawHost
                    const protocol = server.config.server.https ? 'https' : 'http'
                    fs.writeFileSync(hotFile, `${protocol}://${host}:${address.port}`)
                }
            })

            server.httpServer?.once('close', cleanup)
            process.on('exit', cleanup)
            process.on('SIGINT', () => { cleanup(); process.exit() })
            process.on('SIGTERM', () => { cleanup(); process.exit() })
            process.on('SIGHUP', () => { cleanup(); process.exit() })
        },
    }
}

export default defineConfig(({ command }) => ({
    base: command === 'build' ? `${(process.env.ASSET_URL || '').replace(/\/+$/, '')}/build/` : '',
    publicDir: 'resources/static',
    plugins: [vue(), laravelHotFile()],
    build: {
        manifest: true,
        outDir: 'public/build',
        rollupOptions: {
            input: 'resources/scripts/main.js',
        },
    },
    server: {
        watch: {
            ignored: ['**/.env/**'],
        },
    },
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources'),
            'vue-i18n': 'vue-i18n/dist/vue-i18n.cjs.js',
        },
    },
}))
