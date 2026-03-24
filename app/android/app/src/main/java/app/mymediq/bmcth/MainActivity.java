package app.mymediq.bmcth;

import android.os.Bundle;
import android.webkit.CookieManager;
import android.webkit.WebView;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        
        // Enable cookie persistence for session management
        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(getBridge().getWebView(), true);
        
        // Flush cookies to disk so they persist across app restarts
        cookieManager.flush();
    }
    
    @Override
    public void onPause() {
        super.onPause();
        // Save cookies when app goes to background
        CookieManager.getInstance().flush();
    }
}
