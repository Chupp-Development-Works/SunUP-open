<?php /* $private: which one is picked */ ?>
<fieldset class="choices"><legend>Who can open the files</legend>
  <label><input type="radio" name="private" value="0"<?= $private ? '' : ' checked' ?>><span>Anyone<span class="hint">Fast, and best for pictures and fonts on websites.</span></span></label>
  <label><input type="radio" name="private" value="1"<?= $private ? ' checked' : '' ?>><span>Only people with a link from me<span class="hint">Links without a token say "File not found". Every view comes from your own server.</span></span></label>
</fieldset>
