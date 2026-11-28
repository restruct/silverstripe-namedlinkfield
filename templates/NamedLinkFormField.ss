<div class="fieldgroup LinkFormField">
<%-- A stored link of a type this field no longer allows: read-only, with a notice (#70) --%>
<% if $KeptLinkType %>
    <p class="alert alert-warning namedlink-kept-notice">$KeptLinkNotice</p>
    <div class="namedlink-row namedlink-kept">
        <% loop $KeptLinkFields %>
            <div class="fieldgroupField">$SmallFieldHolder</div>
        <% end_loop %>
    </div>
<% else %>
    <div class="namedlink-row">
        <div class="fieldgroupField LinkFormFieldTitle">
            $fieldTitle.SmallFieldHolder()
        </div>
        <%-- Hidden, not removed, with a single allowed type: the entwine reads its value --%>
        <div class="fieldgroupField LinkFormFieldLinkmode<% if $HideLinkmode %> d-none<% end_if %>">
            $fieldLinkmode.SmallFieldHolder()
        </div>
    </div>
    <div class="namedlink-row">
        <div class="fieldgroupField LinkFormFieldPageID">
            $fieldPageID.SmallFieldHolder()
            <label class="right">(&uarr; Select Page to link to)</label>
        </div>
        <div class="fieldgroupField LinkFormFieldPageAnchor">
            $fieldPageAnchor.SmallFieldHolder()
    <%--        <label class="right">(&uarr; Anchor on page (optional))</label>--%>
        </div>
        <div class="fieldgroupField LinkFormFieldFileID">
            $fieldFileID.SmallFieldHolder()
            <label class="right">(&uarr; Select File to link to)</label>
        </div>
        <div class="fieldgroupField LinkFormFieldCustomURL">
            $fieldCustomURL.SmallFieldHolder()
            <label class="right">(&uarr; Enter URL/E-mail)</label>
        </div>
        <div class="fieldgroupField LinkFormFieldShortcode">
            $fieldShortcode.SmallFieldHolder()
            <label class="right">(&uarr; Enter Shortcode)</label>
        </div>
    </div>
<% end_if %>
</div>
