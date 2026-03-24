#!/bin/bash
FAVICON="/Applications/XAMPP/xamppfiles/htdocs/mymediqhmis/uploads/hospital/bmcth_app_logo.png"
BASE="/Applications/XAMPP/xamppfiles/htdocs/mymediqhmis/app/android/app/src/main/res"
TEMP_DIR="/tmp/icon_gen"

# Create temp directory
mkdir -p "$TEMP_DIR"

# Function to create padded icon (70% of size to leave safe zone for adaptive icons)
create_padded_icon() {
    local size=$1
    local output=$2
    local padded_size=$((size * 70 / 100))
    local temp_resized="$TEMP_DIR/temp_${size}.png"
    local temp_padded="$TEMP_DIR/padded_${size}.png"
    
    # Resize logo to 70% of target size
    sips -z $padded_size $padded_size "$FAVICON" --out "$temp_resized" > /dev/null 2>&1
    
    # Create white background and composite
    sips -z $size $size "$temp_resized" --out "$temp_padded" --padColor FFFFFF --padToHeightWidth $size $size > /dev/null 2>&1
    
    # Copy to final destination
    cp "$temp_padded" "$output"
}

# Generate regular icons (full size for legacy devices)
sips -z 48 48 "$FAVICON" --out "$BASE/mipmap-mdpi/ic_launcher.png" > /dev/null 2>&1
sips -z 48 48 "$FAVICON" --out "$BASE/mipmap-mdpi/ic_launcher_round.png" > /dev/null 2>&1
sips -z 72 72 "$FAVICON" --out "$BASE/mipmap-hdpi/ic_launcher.png" > /dev/null 2>&1
sips -z 72 72 "$FAVICON" --out "$BASE/mipmap-hdpi/ic_launcher_round.png" > /dev/null 2>&1
sips -z 96 96 "$FAVICON" --out "$BASE/mipmap-xhdpi/ic_launcher.png" > /dev/null 2>&1
sips -z 96 96 "$FAVICON" --out "$BASE/mipmap-xhdpi/ic_launcher_round.png" > /dev/null 2>&1
sips -z 144 144 "$FAVICON" --out "$BASE/mipmap-xxhdpi/ic_launcher.png" > /dev/null 2>&1
sips -z 144 144 "$FAVICON" --out "$BASE/mipmap-xxhdpi/ic_launcher_round.png" > /dev/null 2>&1
sips -z 192 192 "$FAVICON" --out "$BASE/mipmap-xxxhdpi/ic_launcher.png" > /dev/null 2>&1
sips -z 192 192 "$FAVICON" --out "$BASE/mipmap-xxxhdpi/ic_launcher_round.png" > /dev/null 2>&1

# Generate foreground icons with padding for adaptive icons (Android 8.0+)
echo "Generating adaptive icon foregrounds with safe zone padding..."
create_padded_icon 108 "$BASE/mipmap-mdpi/ic_launcher_foreground.png"
create_padded_icon 162 "$BASE/mipmap-hdpi/ic_launcher_foreground.png"
create_padded_icon 216 "$BASE/mipmap-xhdpi/ic_launcher_foreground.png"
create_padded_icon 324 "$BASE/mipmap-xxhdpi/ic_launcher_foreground.png"
create_padded_icon 432 "$BASE/mipmap-xxxhdpi/ic_launcher_foreground.png"

# Cleanup
rm -rf "$TEMP_DIR"

echo "✓ Icons replaced with hospital logo!"
echo "✓ Adaptive icons generated with safe zone padding"
echo "✓ Full logo will be visible on all Android versions"
