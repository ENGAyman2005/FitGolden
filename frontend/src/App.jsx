import { useState, useEffect } from 'react'

export default function App() {
  const [apiStatus, setApiStatus] = useState('checking') // 'checking' | 'connected' | 'error'
  const [apiResponse, setApiResponse] = useState(null)
  const [errorMessage, setErrorMessage] = useState(null)
  const [lastChecked, setLastChecked] = useState(null)

  const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api'

  const checkBackendHealth = async () => {
    setApiStatus('checking')
    setErrorMessage(null)
    try {
      const response = await fetch(`${apiBaseUrl}/health`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
        },
      })

      if (!response.ok) {
        throw new Error(`HTTP error ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()
      setApiResponse(data)
      setApiStatus('connected')
    } catch (err) {
      setErrorMessage(err.message || 'Failed to connect to backend API')
      setApiStatus('error')
    } finally {
      setLastChecked(new Date().toLocaleTimeString())
    }
  }

  useEffect(() => {
    checkBackendHealth()
  }, [])

  return (
    <div className="min-h-screen bg-slate-900 text-slate-100 flex flex-col justify-between p-6">
      <header className="max-w-4xl w-full mx-auto flex items-center justify-between border-b border-slate-800 pb-4">
        <div className="flex items-center space-x-3">
          <div className="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center font-black text-slate-950 text-xl shadow-lg shadow-amber-500/20">
            FG
          </div>
          <div>
            <h1 className="text-xl font-bold tracking-tight text-white">FitGolden</h1>
            <p className="text-xs text-slate-400">Project Initialization & Verification</p>
          </div>
        </div>
        <div className="flex items-center space-x-2">
          <span className="text-xs px-2.5 py-1 rounded-full bg-slate-800 border border-slate-700 text-slate-300">
            Phase: Setup Only
          </span>
        </div>
      </header>

      <main className="max-w-4xl w-full mx-auto my-8 space-y-6">
        {/* Architecture Overview Card */}
        <div className="bg-slate-800/60 border border-slate-700/60 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
          <h2 className="text-lg font-semibold text-slate-100 mb-2">Stack Architecture Verification</h2>
          <p className="text-sm text-slate-400 mb-6">
            FitGolden architecture maintains complete physical and operational separation between the Laravel REST API backend and the React SPA frontend.
          </p>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {/* Frontend Panel */}
            <div className="bg-slate-900/70 border border-slate-800 rounded-xl p-4">
              <div className="flex items-center justify-between mb-2">
                <span className="text-xs font-semibold uppercase tracking-wider text-amber-400">Frontend Client</span>
                <span className="text-xs bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-2 py-0.5 rounded-md font-mono">
                  React + Vite + Tailwind
                </span>
              </div>
              <ul className="text-xs text-slate-300 space-y-1.5 mt-3">
                <li>• <strong className="text-slate-100">Port:</strong> 5173</li>
                <li>• <strong className="text-slate-100">Styling:</strong> Tailwind CSS v4</li>
                <li>• <strong className="text-slate-100">API Target:</strong> <code className="bg-slate-950 px-1 py-0.5 rounded text-amber-300">{apiBaseUrl}</code></li>
              </ul>
            </div>

            {/* Backend Panel */}
            <div className="bg-slate-900/70 border border-slate-800 rounded-xl p-4">
              <div className="flex items-center justify-between mb-2">
                <span className="text-xs font-semibold uppercase tracking-wider text-amber-400">Backend API</span>
                <span className="text-xs bg-blue-500/10 text-blue-400 border border-blue-500/20 px-2 py-0.5 rounded-md font-mono">
                  Laravel REST API
                </span>
              </div>
              <ul className="text-xs text-slate-300 space-y-1.5 mt-3">
                <li>• <strong className="text-slate-100">Port:</strong> 8000</li>
                <li>• <strong className="text-slate-100">Database Engine:</strong> MySQL (fitgolden)</li>
                <li>• <strong className="text-slate-100">Health Endpoint:</strong> <code className="bg-slate-950 px-1 py-0.5 rounded text-amber-300">/api/health</code></li>
              </ul>
            </div>
          </div>
        </div>

        {/* API Communication Live Status Card */}
        <div className="bg-slate-800/60 border border-slate-700/60 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
              <h2 className="text-lg font-semibold text-slate-100">Backend Communication Status</h2>
              <p className="text-xs text-slate-400 mt-1">
                Real-time ping to <code className="text-amber-300">{apiBaseUrl}/health</code>
              </p>
            </div>

            <div className="flex items-center space-x-3">
              {apiStatus === 'checking' && (
                <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/20">
                  <span className="w-2 h-2 rounded-full bg-amber-400 mr-2 animate-pulse"></span>
                  Connecting...
                </span>
              )}
              {apiStatus === 'connected' && (
                <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                  <span className="w-2 h-2 rounded-full bg-emerald-400 mr-2"></span>
                  Backend Connected
                </span>
              )}
              {apiStatus === 'error' && (
                <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-rose-500/10 text-rose-400 border border-rose-500/20">
                  <span className="w-2 h-2 rounded-full bg-rose-400 mr-2"></span>
                  Backend Unreachable
                </span>
              )}

              <button
                onClick={checkBackendHealth}
                className="px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-medium text-xs transition duration-150 shadow-md shadow-amber-500/10 cursor-pointer"
              >
                Test Connection
              </button>
            </div>
          </div>

          {/* Response Payload Display */}
          <div className="bg-slate-950/80 rounded-xl p-4 border border-slate-800 font-mono text-xs">
            <div className="flex items-center justify-between text-slate-400 mb-2 border-b border-slate-800 pb-2">
              <span>HTTP Response Payload</span>
              {lastChecked && <span>Last checked: {lastChecked}</span>}
            </div>

            {apiStatus === 'checking' && (
              <div className="text-slate-500 italic py-4 text-center">
                Querying backend endpoint...
              </div>
            )}

            {apiStatus === 'connected' && apiResponse && (
              <pre className="text-emerald-400 overflow-x-auto p-2">
                {JSON.stringify(apiResponse, null, 2)}
              </pre>
            )}

            {apiStatus === 'error' && (
              <div className="text-rose-400 py-2">
                <p className="font-semibold">Connection Failed:</p>
                <p className="mt-1 text-slate-400">{errorMessage}</p>
                <p className="mt-3 text-[11px] text-slate-500">
                  Ensure the Laravel API server is running on <code className="text-amber-300">http://127.0.0.1:8000</code>.
                </p>
              </div>
            )}
          </div>
        </div>
      </main>

      <footer className="max-w-4xl w-full mx-auto border-t border-slate-800 pt-4 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-2">
        <p>FitGolden Platform — Phase 5: Initialization & Setup</p>
        <p>No business modules or authentication implemented</p>
      </footer>
    </div>
  )
}
