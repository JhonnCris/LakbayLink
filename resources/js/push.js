import { initializeApp } from 'firebase/app';
import { getMessaging, getToken, isSupported } from 'firebase/messaging';

export async function registerPush(serviceWorkerRegistration) {
    if (!await isSupported()) throw new Error('Push unsupported');
    const app = initializeApp({
        projectId: 'lakbaylink-6cbad',
        appId: '1:41129339925:web:cce1e073356b56b0aef21c',
        messagingSenderId: '41129339925',
        apiKey: 'AIzaSyCXJsF4r54JFyy2USZXV8jVFB99Ke_KFes',
    });
    return getToken(getMessaging(app), {
        serviceWorkerRegistration,
        vapidKey: 'BA7goY2qW-ebY5_mQBbhwLPQki-L-Kiq4AwftaWmtVvxDqmA_psPAu32ofrNNiFoKyUtS-Sxl7-84gLzlorDlnU',
    });
}
