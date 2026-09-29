#!/bin/bash

# --------------------------------------------------------------------------- #
  SVGSRC=`echo $* | sed 's/ /\n/g' | #
          grep "\.svg$" | head -n 1`
  OUTDIR=`echo $* | sed 's/ /\n/g'         | #
          grep -- "^--outdir=" | head -n 1 | #
          cut -d '=' -f 2-`
# --------------------------------------------------------------------------- #
  if [ "$SVGSRC" == "" ] ||  [ "$OUTDIR" == "" ]
  then echo "USAGE: $0 source.svg --outdir=/path/to/output"; exit 0; fi
  if [ ! -f "$SVGSRC" ]
  then echo -e "\e[31m$SVGSRC DOES NOT EXIST\e[0m"; exit 0; fi
  if [ ! -d "$OUTDIR" ]
  then echo -e "\e[31m$OUTDIR NOT A FOLDER\e[0m"; exit 0; fi
# =========================================================================== #
# DO IT NOW!
# =========================================================================== #
  SVGSRC=`realpath $SVGSRC`
  OUTDIR=`realpath $OUTDIR`
# --------------------------------------------------------------------------- #
# MOVE ALL LAYERS ON SEPARATE LINES IN A TMP FILE
# --------------------------------------------------------------------------- #
  sed ':a;N;$!ba;s/\n//g' $SVGSRC        | # REMOVE ALL LINEBREAKS
  sed 's/<g/\n&/g'                       | # MOVE GROUP TO NEW LINES
  sed '/groupmode="layer"/s/<g/4Fgt7R/g' | # PLACEHOLDER FOR LAYERGROUP OPEN
  sed ':a;N;$!ba;s/\n/ /g'               | # REMOVE ALL LINEBREAKS
  sed 's/4Fgt7R/\n<g/g'                  | # RESTORE LAYERGROUP OPEN + NEWLINE
  sed 's/display:none/display:inline/g'  | # MAKE VISIBLE EVEN WHEN HIDDEN
  sed 's/<\/svg>/\n&/g'                  | # CLOSE TAG ON SEPARATE LINE
  sed "s/^[ \t]*//"                      | # REMOVE LEADING BLANKS
  tr -s ' '                              | # REMOVE CONSECUTIVE BLANKS
  tee > ${SVGSRC%%.*}.tmp                  # WRITE TO TEMPORARY FILE
# --------------------------------------------------------------------------- #
# WRITE ONE SVG PER LAYERNAME
# --------------------------------------------------------------------------- #
 (IFS=$'\n';
  for LAYERNAME in `grep "^<g" ${SVGSRC%%.*}.tmp     | # GET ALL GROUPS/LAYERS
                    sed 's/</\n</g'                  | # PUT TAGS ON NL
                    sed  '/^<g/s/pe:label/\nlabel/'  | # PUT NAME LABEL ON NL 
                    grep '^label' | cut -d "\"" -f 2 | # EXTRACT NAME
                    grep -v '^XX_'                   | # IGNORE XX_ NAMED
                    sort -u`                           # UNIFY NAMES
   do
       SVGOUT="${OUTDIR}/${LAYERNAME}.svg"
       echo "CREATING $SVGOUT"
     # ----------------------------------------------------------------- #
       head -n 1 ${SVGSRC%%.*}.tmp                      >  ${SVGOUT}.tmp
       grep "pe:label=\"$LAYERNAME\"" ${SVGSRC%%.*}.tmp >> ${SVGOUT}.tmp
       echo "</svg>"                                    >> ${SVGOUT}.tmp
      # ----------------------------------------------------------------- #
        scour -q --remove-metadata        \
              --shorten-ids --indent=none \
              --disable-style-to-xml      \
              --strip-xml-prolog          \
              --enable-id-stripping       \
              --enable-comment-stripping  \
              -i ${SVGOUT}.tmp -o ${SVGOUT}
      # ----------------------------------------------------------------- #
        rm ${SVGOUT}.tmp
  done;)
# --------------------------------------------------------------------------- #
  rm ${SVGSRC%%.*}.tmp
# =========================================================================== #

exit 0;
