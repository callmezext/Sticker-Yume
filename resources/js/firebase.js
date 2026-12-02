import { initializeApp, getApps } from 'firebase/app';
import {
    getAuth,
    GoogleAuthProvider,
    RecaptchaVerifier,
    createUserWithEmailAndPassword,
    signInWithEmailAndPassword,
    signInWithPhoneNumber,
    signInWithPopup,
    signOut,
    updateProfile,
} from 'firebase/auth';

const firebaseConfig = {
    apiKey: import.meta.env.VITE_FIREBASE_API_KEY || '',
    authDomain: import.meta.env.VITE_FIREBASE_AUTH_DOMAIN || '',
    projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID || '',
    storageBucket: import.meta.env.VITE_FIREBASE_STORAGE_BUCKET || '',
    messagingSenderId: import.meta.env.VITE_FIREBASE_MESSAGING_SENDER_ID || '',
    appId: import.meta.env.VITE_FIREBASE_APP_ID || '',
};

let authInstance = null;
let recaptchaVerifier = null;
let pendingConfirmation = null;

export function isFirebaseConfigured() {
    return Boolean(firebaseConfig.apiKey && firebaseConfig.projectId && firebaseConfig.authDomain);
}

function getFirebaseAuth() {
    if (!isFirebaseConfigured()) {
        throw new Error('Konfigurasi Firebase belum diisi pada file .env (VITE_FIREBASE_*).');
    }
    if (!authInstance) {
        const app = getApps().length > 0 ? getApps()[0] : initializeApp(firebaseConfig);
        authInstance = getAuth(app);
    }
    return authInstance;
}

export function formatFirebaseError(error) {
    const code = error?.code || '';
    const map = {
        'auth/unauthorized-domain':
            'Domain lokal belum diizinkan di Firebase Console. Tambahkan 127.0.0.1 dan localhost di Authentication > Settings > Authorized domains.',
        'auth/operation-not-allowed':
            'Metode login ini belum diaktifkan di Firebase Console (Authentication > Sign-in method).',
        'auth/popup-closed-by-user': 'Popup login Google ditutup sebelum selesai.',
        'auth/popup-blocked': 'Popup login Google diblokir browser. Izinkan popup lalu coba lagi.',
        'auth/invalid-credential': 'Email atau password Firebase tidak valid.',
        'auth/wrong-password': 'Password tidak cocok.',
        'auth/user-not-found': 'Akun dengan email tersebut belum terdaftar di Firebase.',
        'auth/email-already-in-use': 'Email sudah terdaftar di Firebase. Silakan masuk.',
        'auth/weak-password': 'Password minimal 6 karakter (disarankan 8+ karakter).',
        'auth/invalid-phone-number': 'Format nomor HP tidak valid. Gunakan format internasional (+628...).',
        'auth/invalid-verification-code': 'Kode OTP SMS tidak cocok.',
        'auth/billing-not-enabled':
            'Firebase Phone SMS OTP membutuhkan Blaze plan atau Test Phone Numbers di Firebase Console. Gunakan tab Email OTP 6-digit untuk pengujian gratis.',
    };
    return map[code] || error?.message || 'Autentikasi Firebase gagal.';
}

export async function firebaseSignInWithGoogle() {
    const auth = getFirebaseAuth();
    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    const credential = await signInWithPopup(auth, provider);
    const idToken = await credential.user.getIdToken(true);
    return { idToken, user: credential.user };
}

export async function firebaseSignInEmail(email, password) {
    const auth = getFirebaseAuth();
    const credential = await signInWithEmailAndPassword(auth, email, password);
    const idToken = await credential.user.getIdToken(true);
    return { idToken, user: credential.user };
}

export async function firebaseRegisterEmail(name, email, password) {
    const auth = getFirebaseAuth();
    const credential = await createUserWithEmailAndPassword(auth, email, password);
    if (name && name.trim() !== '') {
        await updateProfile(credential.user, { displayName: name.trim() });
    }
    const idToken = await credential.user.getIdToken(true);
    return { idToken, user: credential.user };
}

export async function firebaseSendPhoneOtp(phoneNumber, containerId = 'firebase-recaptcha-container') {
    const auth = getFirebaseAuth();
    if (recaptchaVerifier) {
        recaptchaVerifier.clear();
        recaptchaVerifier = null;
    }
    recaptchaVerifier = new RecaptchaVerifier(auth, containerId, {
        size: 'invisible',
    });
    pendingConfirmation = await signInWithPhoneNumber(auth, phoneNumber, recaptchaVerifier);
    return true;
}

export async function firebaseConfirmPhoneOtp(code) {
    if (!pendingConfirmation) {
        throw new Error('Kirim kode OTP SMS terlebih dahulu.');
    }
    const credential = await pendingConfirmation.confirm(code);
    const idToken = await credential.user.getIdToken(true);
    pendingConfirmation = null;
    return { idToken, user: credential.user };
}

export async function firebaseSignOutSafe() {
    if (!isFirebaseConfigured() || !authInstance) {
        return;
    }
    try {
        await signOut(authInstance);
    } catch {
        // Ignore client sign-out error during local cleanup.
    }
}
