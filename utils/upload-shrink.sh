#!/bin/bash

  set -euo pipefail

  SCRIPTPATH="$( cd -- "$(dirname "$0")" >/dev/null 2>&1 ; pwd -P )"
# --------------------------------------------------------------------------- #
# CONFIGURATION
# --------------------------------------------------------------------------- #
  CONF="${SCRIPTPATH}/../inc/config.php"
  SITEBASE=`grep '^$siteUrl' $CONF | head -n 1 | cut -d "'" -f 2`
  SECRET=`grep 'SHRINK_SECRET' $CONF | head -n 1 | cut -d "'" -f 4`
  URL="$SITEBASE/core/upload-shrink.php"

  TMPDIR="./tmp"
  if [ ! -d $TMPDIR ]
  then echo "NO TMP DIR";exit 0
  fi

  # ENCODING
  PRESET="medium"
  CRF=23
  VARIANTS=(0720 1280 1920)

# --------------------------------------------------------------------------- #
# GET TASKS
# --------------------------------------------------------------------------- #
  echo "Checking for video tasks..."
  TASKS=$(curl -fsS \
      -H "X-Video-Secret: $SECRET" \
      "$URL?action=tasks")

  COUNT=$(echo "$TASKS" | jq '.tasks | length')
  echo "Found $COUNT tasks."
  if [[ "$COUNT" -eq 0 ]]
  then exit 0
  fi

# --------------------------------------------------------------------------- #
# PROCESS TASKS
# --------------------------------------------------------------------------- #
  echo "$TASKS" | jq -c '.tasks[]' | #
  while read -r TASK; do

     HASH=$(echo "$TASK" | jq -r '.hash')
     SOURCE=$(echo "$TASK" | jq -r '.source')

     echo
     echo "======================================"
     echo "Processing: $SOURCE"
     echo "Hash: $HASH"
     echo "======================================"

     ORIGINAL="$TMPDIR/$HASH-original.mp4"
     POSTER="$TMPDIR/$HASH.webp"

     # DOWNLOAD ORIGINAL
     # ----------------------------------------------------------------- #
      echo "Downloading original..."
      curl -fSL \
          "$SITEBASE/$SOURCE" \
          -o "$ORIGINAL"

      # VERIFY ORIGINAL HASH
     # ----------------------------------------------------------------- #
      ACTUAL_HASH=$(sha256sum "$ORIGINAL" | cut -d ' ' -f 1)
      if [[ "$ACTUAL_HASH" != "$HASH" ]]; then
          echo "ERROR: Original hash mismatch!"
          rm -f "$ORIGINAL"
          continue
      fi

     # GENERATE VIDEO VARIANTS
     # ----------------------------------------------------------------- #
       for WIDTH in "${VARIANTS[@]}"
        do OUTPUT="$TMPDIR/$HASH-$WIDTH.mp4"
           echo "Encoding ${WIDTH}px..."
           ffmpeg -y -i "$ORIGINAL" \
               -map 0:v:0 -map '0:a:0?' \
               -vf "scale='min($WIDTH,iw)':-2" \
               -c:v libx264 \
               -preset "$PRESET" \
               -crf "$CRF" \
               -pix_fmt yuv420p \
               -c:a aac \
               -b:a 128k \
               -movflags +faststart \
               "$OUTPUT"
       done

     # GENERATE POSTER
     # ----------------------------------------------------------------- #
       echo "Creating poster..."
       ffmpeg -y -ss 1 -i "$ORIGINAL" \
           -frames:v 1 \
           -vf "scale='min(1280,iw)':-2" \
           -c:v libwebp \
           -quality 80 \
           "$POSTER"

     # UPLOAD ALL FILES
     # ----------------------------------------------------------------- #
       echo "Uploading..."
       curl -fsS \
           -X POST "$URL" \
           -H "X-Video-Secret: $SECRET" \
           -F "action=upload" \
           -F "hash=$HASH" \
           -F "mp4_720=@$TMPDIR/$HASH-0720.mp4;type=video/mp4" \
           -F "mp4_1280=@$TMPDIR/$HASH-1280.mp4;type=video/mp4" \
           -F "mp4_1920=@$TMPDIR/$HASH-1920.mp4;type=video/mp4" \
           -F "poster=@$POSTER;type=image/webp"
       echo
       echo "SUCCESS: $SOURCE"

     # CLEANUP
     # ----------------------------------------------------------------- #
       rm -f "$ORIGINAL" "$POSTER"
       for WIDTH in "${VARIANTS[@]}"; do
           rm -f "$TMPDIR/$HASH-$WIDTH.mp4"
       done
done
# --------------------------------------------------------------------------- #

echo
echo "All tasks processed."
exit 0;
