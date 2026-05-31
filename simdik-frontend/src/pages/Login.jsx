import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { User, Lock, Eye, EyeOff, HelpCircle, ArrowRight, X, Mail, CheckCircle } from 'lucide-react'
import api from '../lib/axios'

export default function Login() {
  const navigate = useNavigate()
  const [role, setRole]         = useState('pendidik')
  const [email, setEmail]       = useState('')
  const [password, setPassword] = useState('')
  const [showPass, setShowPass] = useState(false)
  const [error, setError]       = useState('')
  const [loading, setLoading]   = useState(false)

  // FIX: state untuk modal forgot password
  const [showForgot, setShowForgot]     = useState(false)
  const [forgotEmail, setForgotEmail]   = useState('')
  const [forgotLoading, setForgotLoading] = useState(false)
  const [forgotError, setForgotError]   = useState('')
  const [forgotSent, setForgotSent]     = useState(false)

  const handleLogin = async (e) => {
    e.preventDefault()
    setError('')
    setLoading(true)
    try {
      const res = await api.post('/auth/login', { email, password, role })
      localStorage.setItem('token', res.data.token)
      localStorage.setItem('role',  res.data.role)
      localStorage.setItem('user',  JSON.stringify(res.data.user))

      if (res.data.role === 'tata_usaha') {
        navigate('/admin/dashboard')
      } else {
        navigate('/pendidik/dashboard')
      }
    } catch (err) {
      const status = err.response?.status
      const data   = err.response?.data
      if (status === 403 && data?.status === 'pending') {
        localStorage.setItem('pending_user', JSON.stringify(data.data))
        navigate('/pending')
      } else {
        setError(data?.message || 'Login gagal, periksa kembali kredensial Anda')
      }
    } finally {
      setLoading(false)
    }
  }

  // FIX: handler forgot password kirim ke API
  const handleForgotPassword = async (e) => {
    e.preventDefault()
    setForgotError('')
    setForgotLoading(true)
    try {
      await api.post('/auth/forgot-password', {
        email: forgotEmail,
        role,
      })
      setForgotSent(true)
    } catch (err) {
      setForgotError(
        err.response?.data?.message || 'Gagal mengirim email. Coba beberapa saat lagi.'
      )
    } finally {
      setForgotLoading(false)
    }
  }

  const closeForgot = () => {
    setShowForgot(false)
    setForgotEmail('')
    setForgotError('')
    setForgotSent(false)
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-[#b8d4e8] via-[#d4e8d8] to-[#c8dce8] flex flex-col items-center justify-center p-4">

      {/* Card */}
      <div className="w-full max-w-sm bg-white rounded-3xl shadow-lg p-8">

        {/* Logo */}
        <div className="flex flex-col items-center mb-8">
          <div className="w-16 h-16 mb-4">
            <svg viewBox="0 0 100 100" className="w-full h-full">
              <polygon points="50,5 95,27.5 95,72.5 50,95 5,72.5 5,27.5" fill="#1a4a6b" />
              <polygon points="50,15 85,32.5 85,67.5 50,85 15,67.5 15,32.5" fill="#2a6a9b" />
              <path d="M35 40 Q50 25 65 40 L65 65 Q50 75 35 65 Z" fill="#e8a020" />
              <path d="M42 35 Q50 20 58 35" fill="none" stroke="#4ab8d8" strokeWidth="4" strokeLinecap="round" />
            </svg>
          </div>
          <h1 className="text-2xl font-bold text-[#1a4a6b]">Selamat Datang</h1>
          <p className="text-sm text-gray-400 mt-1">Management Information System</p>
        </div>

        {/* Switch Role */}
        <div className="flex bg-gray-100 rounded-xl p-1 mb-6">
          {[
            { value: 'pendidik',   label: 'Pendidik/Tendik' },
            { value: 'tata_usaha', label: 'Tata Usaha'      },
          ].map((r) => (
            <button
              key={r.value}
              onClick={() => { setRole(r.value); setError('') }}
              className={`flex-1 py-2.5 text-sm rounded-lg font-medium transition-all
                ${role === r.value
                  ? 'bg-[#1a4a6b] text-white shadow'
                  : 'text-gray-500 hover:text-gray-700'
                }`}
            >
              {r.label}
            </button>
          ))}
        </div>

        {/* Error */}
        {error && (
          <div className="bg-red-50 text-red-600 text-sm px-4 py-3 rounded-xl mb-4 border border-red-100">
            {error}
          </div>
        )}

        {/* Form */}
        <form onSubmit={handleLogin} className="space-y-4">
          {/* Email */}
          <div>
            <label className="text-sm font-medium text-gray-700 block mb-1.5">
              Email
            </label>
            <div className="relative">
              <User size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
              <input
                type="email"
                value={email}
                onChange={e => setEmail(e.target.value)}
                required
                placeholder="nama@ihsantauhid.sch.id"
                className="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#1a4a6b]/20 focus:border-[#1a4a6b]/30"
              />
            </div>
          </div>

          {/* Password */}
          <div>
            <label className="text-sm font-medium text-gray-700 block mb-1.5">
              Password
            </label>
            <div className="relative">
              <Lock size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
              <input
                type={showPass ? 'text' : 'password'}
                value={password}
                onChange={e => setPassword(e.target.value)}
                required
                placeholder="••••••••"
                className="w-full pl-10 pr-10 py-3 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#1a4a6b]/20 focus:border-[#1a4a6b]/30"
              />
              <button
                type="button"
                onClick={() => setShowPass(!showPass)}
                className="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
              >
                {showPass ? <EyeOff size={16} /> : <Eye size={16} />}
              </button>
            </div>
            {/* FIX: tombol lupa password sekarang membuka modal yang fungsional */}
            <div className="text-right mt-1.5">
              <button
                type="button"
                onClick={() => { setShowForgot(true); setForgotEmail(email) }}
                className="text-xs text-[#1a4a6b] font-medium hover:underline"
              >
                Lupa Password?
              </button>
            </div>
          </div>

          {/* Submit */}
          <button
            type="submit"
            disabled={loading}
            className="w-full flex items-center justify-center gap-2 bg-[#1a4a6b] text-white py-3 rounded-xl text-sm font-semibold hover:bg-[#15395a] transition-colors disabled:opacity-60 mt-2"
          >
            {loading ? 'Memproses...' : (
              <>Masuk <ArrowRight size={16} /></>
            )}
          </button>
        </form>

        {/* Register link — hanya untuk pendidik */}
        {role === 'pendidik' && (
          <p className="text-center text-sm text-gray-500 mt-4">
            Belum punya akun?{' '}
            <Link to="/register" className="text-[#1a4a6b] font-semibold hover:underline">
              Registrasi di sini
            </Link>
          </p>
        )}

        {/* Bantuan */}
        <div className="mt-6 pt-4 border-t border-gray-100">
          <p className="text-center text-xs text-gray-400 uppercase tracking-widest mb-3">Bantuan</p>
          <div className="flex justify-center gap-4">
            <button className="text-gray-400 hover:text-gray-600">
              <HelpCircle size={20} />
            </button>
          </div>
        </div>
      </div>

      {/* Footer */}
      <p className="text-xs text-gray-500 mt-6">© {new Date().getFullYear()} YAYASAN IHSAN TAUHID</p>

      {/* ─── FIX: Modal Lupa Password ─────────────────── */}
      {showForgot && (
        <div className="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
          <div className="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
            <div className="flex items-center justify-between mb-5">
              <h2 className="text-base font-bold text-[#1a4a6b]">Lupa Password</h2>
              <button onClick={closeForgot} className="text-gray-400 hover:text-gray-600">
                <X size={18} />
              </button>
            </div>

            {forgotSent ? (
              /* Tampilkan konfirmasi setelah email dikirim */
              <div className="text-center py-4">
                <CheckCircle size={40} className="mx-auto text-green-500 mb-3" />
                <p className="text-sm font-semibold text-gray-800 mb-2">Email Terkirim</p>
                <p className="text-sm text-gray-500 leading-relaxed">
                  Jika email <strong>{forgotEmail}</strong> terdaftar di sistem,
                  link reset password telah dikirim. Periksa inbox atau folder spam Anda.
                </p>
                <p className="text-xs text-gray-400 mt-3">Link berlaku selama 60 menit.</p>
                <button
                  onClick={closeForgot}
                  className="mt-5 w-full bg-[#1a4a6b] text-white py-2.5 rounded-xl text-sm font-semibold hover:bg-[#15395a]"
                >
                  Kembali ke Login
                </button>
              </div>
            ) : (
              /* Form input email */
              <form onSubmit={handleForgotPassword} className="space-y-4">
                <p className="text-sm text-gray-500 leading-relaxed">
                  Masukkan email yang terdaftar. Kami akan mengirimkan link untuk reset password.
                </p>

                {forgotError && (
                  <div className="bg-red-50 text-red-600 text-sm px-3 py-2.5 rounded-lg border border-red-100">
                    {forgotError}
                  </div>
                )}

                <div>
                  <label className="text-sm font-medium text-gray-700 block mb-1.5">Email</label>
                  <div className="relative">
                    <Mail size={15} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
                    <input
                      type="email"
                      required
                      value={forgotEmail}
                      onChange={e => setForgotEmail(e.target.value)}
                      placeholder="nama@ihsantauhid.sch.id"
                      className="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#1a4a6b]/20"
                    />
                  </div>
                  <p className="text-xs text-gray-400 mt-1">
                    Role saat ini: <span className="font-medium">{role === 'pendidik' ? 'Pendidik/Tendik' : 'Tata Usaha'}</span>
                  </p>
                </div>

                <button
                  type="submit"
                  disabled={forgotLoading}
                  className="w-full bg-[#1a4a6b] text-white py-2.5 rounded-xl text-sm font-semibold hover:bg-[#15395a] disabled:opacity-60"
                >
                  {forgotLoading ? 'Mengirim...' : 'Kirim Link Reset Password'}
                </button>
              </form>
            )}
          </div>
        </div>
      )}
    </div>
  )
}
