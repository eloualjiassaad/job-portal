<dt class="col-sm-3">Localisation</dt>
<dd class="col-sm-9">{{ $offer->location }}</dd>

<dt class="col-sm-3">Type de contrat</dt>
<dd class="col-sm-9">{{ $offer->contractTypeLabel() }}</dd>

@if ($offer->category)
    <dt class="col-sm-3">Catégorie d’emploi</dt>
    <dd class="col-sm-9">{{ $offer->category->name }}</dd>
@endif

@if ($offer->salary)
    <dt class="col-sm-3">Salaire</dt>
    <dd class="col-sm-9">{{ $offer->salary }}</dd>
@endif

<dt class="col-sm-3">Date limite de candidature</dt>
<dd class="col-sm-9">{{ $offer->application_deadline->translatedFormat('d/m/Y') }}</dd>

@if ($offer->required_skills)
    <dt class="col-sm-3">Compétences requises</dt>
    <dd class="col-sm-9">{{ $offer->required_skills }}</dd>
@endif

<dt class="col-sm-3">Description</dt>
<dd class="col-sm-9">{!! nl2br(e($offer->description)) !!}</dd>
