<?php
require_once 'config.php';
require_once 'database.php';
$db = new Database();

// 1. CONTENT FOR ABOUT PAGE
$aboutContent = '
<div class="cms-inner">
    <div class="lang-section lang-tamil">
        <div class="lang-badge">Legacy & Vision</div>
        <h2 class="section-title">கண்ணகி <span style="background: linear-gradient(135deg, #e50914, #f59e0b); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">கலாலயம்</span></h2>
        <div class="section-p">
            கண்ணகி கலாலயம், கடந்த <span class="highlight-text">23 ஆண்டுகளாக</span> இலங்கையின் கலைத்துறையில் ஒரு தூணாக விளங்கி வருகிறது. வீதிநாடகம், மேடை நாடகம், திரைப்படங்கள் மற்றும் குறுந்திரைப்படங்கள் என அனைத்து தளங்களிலும் இயங்கும் கலைஞர்களை இனங்கண்டு, அவர்களுக்கு முறையான பயிற்சிகளை வழங்கி வருகின்றோம்.
        </div>
        <div class="card-grid">
            <div class="feature-card" style="grid-column: span 2;">
                <i class="fas fa-lightbulb" style="color: #f59e0b;"></i>
                <h3 style="color: white; margin-bottom: 15px;">ஏன் இந்த முயற்சி?</h3>
                <p style="color: #aaa; line-height: 1.8;">
                    இலங்கையில் உள்ள பல தமிழ் கலைஞர்கள் அபாரமான திறமைகளை கொண்டிருந்தும், சரியான வாய்ப்புகள் இல்லாமலும், தமது கலைப்பயணத்தை வாழ்வாதாரமாக மாற்ற முடியாமலும் தவிக்கும் சூழல் இன்று நிலவுகிறது. கலைஞர்களின் இந்த நிலையை மாற்றி, அவர்களின் படைப்புகளை உலகம் முழுவதும் உள்ள தமிழ் மக்கள் மத்தியில் கொண்டு சேர்க்கும் ஒரு பாலமாக நாம் இந்த <span style="color: #e50914; font-weight: 700;">TSFlix</span> இணையதளத்தை நாம் ஆரம்பித்துள்ளோம்.
                </p>
            </div>
        </div>
        <div style="margin-top: 60px; background: rgba(229, 9, 20, 0.05); border: 1px solid rgba(229, 9, 20, 0.2); padding: 40px; border-radius: 30px; border-left: 5px solid #e50914;">
            <h3 style="color: white; font-size: 1.8rem; margin-bottom: 20px;">கலைஞர்களுக்கு வேண்டுகෝள்:</h3>
            <p style="color: #ccc; line-height: 1.8;">
                படைப்பாற்றல் மிக்க கலைஞர்களே! உங்கள் கைகளில் உள்ள சிறந்த கதைகள், குறும்படங்கள், ஆவணப்படங்கள் மற்றும் கலைப்படைப்புகளை உரிய தரத்துடன் எம்மிடம் ஒப்படையுங்கள். உங்கள் ஆக்கங்களை எமது TSFlix தளத்தில் பதிவேற்றம் செய்து, அதன் மூலம் நீங்கள் நியாயமான வருமானத்தைப் பெற்றுக்கொள்ள நாங்கள் முழுமையான ஒத்துழைப்பை வழங்குவோம்.
            </p>
            <p style="color: white; font-style: italic; margin-top: 20px; font-weight: 700;">"கலையை நேசிப்போம், கலைஞர்களை உயர்த்துவோம்!"</p>
        </div>
    </div>
</div>
';

// 2. CONTENT FOR CONTACT PAGE
$contactContent = '
<div class="info-card">
    <i class="fas fa-map-marker-alt"></i>
    <div>
        <h4 style="color: white;">Administrative Offices (පරිපාලන කාර්යාල):</h4>
        <p>Kannagi Kalalayam, Colombo 14 & Colombo 09, Sri Lanka.</p>
    </div>
</div>
<div class="info-card">
    <i class="fas fa-phone-alt"></i>
    <div>
        <h4>Phone (දුරකථන):</h4>
        <p style="font-size: 1.1rem; color: #e50914; font-weight: 700;">071 5180852 | 076 7111752 | 072 414 6942</p>
    </div>
</div>
<div class="info-card">
    <i class="fas fa-globe"></i>
    <div>
        <h4>Website (වෙබ් අඩවිය):</h4>
        <p>www.kannagikalalayam.art</p>
    </div>
</div>
';

try {
    // Update About
    $db->update('pages', ['content' => $aboutContent], 'slug = :slug', ['slug' => 'about']);
    
    // Update Contact
    $db->update('pages', ['content' => $contactContent, 'title' => 'Contact Us / අප අමතන්න'], 'slug = :slug', ['slug' => 'contact']);
    
    echo "<h1 style='color:green;'>SUCCESS!</h1><p>Full content for both ABOUT and CONTACT pages has been pushed to the database.</p>";
} catch (Exception $e) {
    echo "<h1 style='color:red;'>FAILED!</h1><p>Error: " . $e->getMessage() . "</p>";
}
