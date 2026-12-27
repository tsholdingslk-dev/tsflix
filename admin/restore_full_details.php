<?php
require_once 'database.php';
$db = new Database();

$beautifulHTML = '
<div class="cms-inner">
    <!-- Tamil Section -->
    <div class="lang-section lang-tamil">
        <div class="lang-badge">Legacy & Vision</div>
        <h2 class="section-title">கண்ணகி <span style="background: linear-gradient(135deg, #e50914, #f59e0b); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">கலாலயம்</span></h2>
        
        <div class="section-p">
            கண்ணகி கலாலயம், கடந்த <span class="highlight-text">23 ஆண்டுகளாக</span> இலங்கையின் கலைத்துறையில் ஒரு தூணாக விளங்கி வருகிறது. வீதிநாடகம், மேடை நாடகம், திரைப்படங்கள் மற்றும் குறுந்திரைப்படங்கள் என அனைத்து தளங்களிலும் இயங்கும் கலைஞர்களை இனங்கண்டு, அவர்களுக்கு முறையான பயிற்சிகளை வழங்கி, கலைத்துறையில் ஒரு நல்வழிப்படுத்தும் உன்னத பணியை நாம் செய்து வருகின்றோம்.
        </div>

        <div class="card-grid">
            <div class="feature-card" style="grid-column: span 2;">
                <i class="fas fa-lightbulb" style="color: #f59e0b;"></i>
                <h3 style="color: white; margin-bottom: 15px;">ஏன் இந்த முயற்சி?</h3>
                <p style="color: #aaa; font-size: 1rem; line-height: 1.8;">
                    இலங்கையில் உள்ள பல தமிழ் கலைஞர்கள் அபாரமான திறமைகளை கொண்டிருந்தும், சரியான வாய்ப்புகள் இல்லாமலும், தமது கலைப்பயணத்தை வாழ்வாதாரமாக மாற்ற முடியாமலும் தவிக்கும் சூழல் இன்று நிலவுகிறது. கலைஞர்களின் இந்த நிலையை மாற்றி, அவர்களின் படைப்புகளை உலகம் முழுவதும் உள்ள தமிழ் மக்கள் மத்தியில் கொண்டு சேர்க்கும் ஒரு பாலமாக நாம் இந்த <span style="color: #e50914; font-weight: 700;">TSFlix</span> இணையதளத்தை நாம் ஆரம்பித்துள்ளோம்.
                </p>
            </div>
        </div>

        <div class="space-y-8" style="margin-top: 50px;">
            <h3 style="color: white; font-size: 1.8rem; margin-bottom: 30px;">எமது நோக்கம் (TSFlix & கண்ணகி கலாலயம் கூட்டுப்பணி):</h3>
            <div style="display: grid; gap: 20px;">
                <div style="display: flex; gap: 15px; background: rgba(255,255,255,0.02); p: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); padding: 20px;">
                    <i class="fas fa-check-circle" style="color: #e50914; margin-top: 5px;"></i>
                    <p style="color: #ccc;"><strong>படைப்புகளுக்கான அங்கீகாரம்:</strong> உங்கள் திறமை முடக்கப்படாமல், சர்வதேச தரத்தில் மக்களைச் சென்றடைய வழிவகை செய்தல்.</p>
                </div>
                <div style="display: flex; gap: 15px; background: rgba(255,255,255,0.02); p: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); padding: 20px;">
                    <i class="fas fa-check-circle" style="color: #e50914; margin-top: 5px;"></i>
                    <p style="color: #ccc;"><strong>வாழ்வாதார உறுதி:</strong> கலைஞர்கள் தமது படைப்புகள் மூலம் போதியளவான வருமானத்தை ஈட்டிக்கொள்ளும் ஒரு தளமாக இது விளங்கும்.</p>
                </div>
                <div style="display: flex; gap: 15px; background: rgba(255,255,255,0.02); p: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); padding: 20px;">
                    <i class="fas fa-check-circle" style="color: #e50914; margin-top: 5px;"></i>
                    <p style="color: #ccc;"><strong>கலைஞர்களின் சங்கமம்:</strong> இலங்கை தமிழ் கலைஞர்களின் படைப்புகளுக்கு ஒரு நிரந்தரமான மற்றும் கௌரவமான டிஜிட்டல் மேடையை அமைத்துக் கொடுத்தல்.</p>
                </div>
            </div>
        </div>

        <!-- Call to Artists -->
        <div style="margin-top: 60px; background: rgba(229, 9, 20, 0.05); border: 1px solid rgba(229, 9, 20, 0.2); padding: 40px; border-radius: 30px; border-left: 5px solid #e50914;">
            <h3 style="color: white; font-size: 1.8rem; margin-bottom: 20px;">கலைஞர்களுக்கு வேண்டுகෝள்:</h3>
            <p style="color: #ccc; font-size: 1.1rem; line-height: 1.8;">
                படைப்பாற்றல் மிக்க கலைஞர்களே! உங்கள் கைகளில் உள்ள சிறந்த கதைகள், குறும்படங்கள், ஆவணப்படங்கள் மற்றும் கலைப்படைப்புகளை உரிய தரத்துடன் <span style="color: white; font-weight: 700;">(Production Quality)</span> எம்மிடம் ஒப்படையுங்கள். முறையான தரக்கட்டுப்பாடுகளுக்குப் பின், உங்கள் ஆக்கங்களை எமது TSFlix தளத்தில் பதிவேற்றம் செய்து, அதன் மூலம் நீங்கள் நியாயமான வருமானத்தைப் பெற்றுக்கொள்ள நாங்கள் முழுமையான ஒத்துழைப்பை வழங்குவோம்.
            </p>
            <p style="color: white; font-style: italic; margin-top: 20px; font-weight: 700; font-size: 1.2rem;">"கலையை நேசிப்போம், கலைஞர்களை உயர்த்துவோம்!"</p>
        </div>
    </div>

    <!-- English Section -->
    <div class="lang-section lang-english" style="margin-top: 100px; padding-top: 80px; border-top: 1px solid rgba(255,255,255,0.05);">
        <div class="lang-badge">International Excellence</div>
        <h2 class="section-title">23 Years of <span style="background: linear-gradient(135deg, #3b82f6, #8b5cf6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Excellence</span></h2>
        
        <div class="section-p">
            Recognized as a leading institution in the Sri Lankan arts sector for 23 years, <span class="highlight-text" style="border-color: #3b82f6;">Kannagi Kalalayam</span> identifies and trains artists in street theater, stage drama, and cinema.
        </div>

        <div style="background: rgba(255,255,255,0.02); padding: 40px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.05);">
            <h3 style="color: white; margin-bottom: 20px;">A Message to Artists:</h3>
            <p style="color: #aaa; line-height: 1.8;">
                Creative artists! Submit your stories, short films, documentaries, and artistic creations with professional production quality. After rigorous quality checks, we will host your work on the TSFlix platform, ensuring you earn a dignified income for your creative efforts.
            </p>
        </div>
    </div>

    <!-- Sinhala Section -->
    <div class="lang-section lang-sinhala" style="margin-top: 100px; padding-top: 80px; border-top: 1px solid rgba(255,255,255,0.05);">
        <div class="lang-badge">Sinhala Version</div>
        <h2 class="section-title">කන්නගි <span style="background: linear-gradient(135deg, #f59e0b, #fbbf24); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">කලායතනය</span></h2>
        
        <div class="section-p">
            වියත් අත්දැකීම් සහිත වසර 23 පුරා ශ්‍රී ලාංකීය කලා ක්ෂේත්‍රයේ ප්‍රමුඛතම ආයතනයක් ලෙස කන්නගි කලායතනය (Kannagi Kalalayam) කටයුතු කරයි. වීදි නාට්‍ය, වේදිකා නාට්‍ය, චිත්‍රපට සහ කෙටි චිත්‍රපට ඇතුළු විවිධ අංශවල නිරත කලාකරුවන් හඳුනාගෙන, ඔවුන්ට නිසි පුහුණුව ලබා දී කලා ක්ෂේත්‍රයේ නිවැරදි මාවතකට යොමු කිරීමේ උදාර කාර්යය අපි ඉටු කරමින් සිටින්නෙමු.
        </div>

        <div style="background: rgba(245, 158, 11, 0.05); border: 1px solid rgba(245, 158, 11, 0.2); padding: 40px; border-radius: 30px;">
            <p style="color: #ccc; line-height: 1.8;">
                නිර්මාණශීලී කලාකරුවනි! ඔබ සතු නිවැරදි ප්‍රමිතියෙන් යුත් (Production Quality) චිත්‍රපට, කෙටි චිත්‍රපට සහ නිර්මාණ අප වෙත ලබා දෙන්න. ඒවායේ ගුණාත්මකභාවය පරීක්ෂා කිරීමෙන් පසු, අපගේ TSFlix වේදිකාව හරහා ප්‍රදර්ශනය කරමින් ඔබට නිසි ආදායමක් ලබා දීමට අපි කටයුතු කරන්නෙමු.
            </p>
        </div>
    </div>

    <!-- Professional Footer Card -->
    <div class="contact-banner">
        <div style="position: relative; z-index: 2;">
            <h2>நிர்வாக அலுவலகம் / Admin Office</h2>
            <p style="opacity: 0.9; font-size: 1.1rem; margin-bottom: 20px;">Kannagi Kalalayam, Colombo 14 & Colombo 09, Sri Lanka.</p>
            
            <div class="contact-info" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="contact-item"><i class="fas fa-phone-alt"></i> 071 5180852</div>
                <div class="contact-item"><i class="fas fa-phone-alt"></i> 076 7111752</div>
                <div class="contact-item"><i class="fas fa-phone-alt"></i> 072 414 6942</div>
                <div class="contact-item"><i class="fas fa-globe"></i> kannagikalalayam.art</div>
            </div>
        </div>
        <i class="fas fa-film" style="position: absolute; right: -20px; bottom: -20px; font-size: 12rem; opacity: 0.1; transform: rotate(-15deg);"></i>
    </div>
</div>
';

$db->update('pages', ['content' => $beautifulHTML], 'slug = :slug', ['slug' => 'about']);
echo "DATABASE UPDATED WITH FULL DETAILS";
?>
